<?php

declare(strict_types=1);

namespace App\Modules\AnalyticsModule\Queries;

use App\Modules\AnalyticsModule\Actions\CalculateStateMetricsAction;
use App\Modules\AnalyticsModule\Actions\ReconstructAgentSessionsAction;
use App\Modules\AnalyticsModule\DTOs\BiFilterDTO;
use App\Modules\AnalyticsModule\DTOs\StateDistributionResult;
use App\Modules\ConnectModule\Models\AgentStateTransition;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Models\TeamMember;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Distribución temporal de estados (Q4, BI-FUN-004). Solo lectura.
 *
 * Alcance individual: motor sobre deltas (ignora duration). Alcance
 * agregado: lee fact_agent_interval. Desconexión inesperada: null + nota
 * (requiere telemetría de plataforma no disponible).
 */
final class GetStateDistributionQuery
{
    public function __construct(
        private readonly CalculateStateMetricsAction $metrics,
        private readonly ReconstructAgentSessionsAction $sessions,
    ) {}

    public function execute(BiFilterDTO $f): StateDistributionResult
    {
        $f->validate();

        if ($f->employeeId !== null) {
            return $this->forEmployee($f);
        }

        return $this->forAggregate($f);
    }

    private function forEmployee(BiFilterDTO $f): StateDistributionResult
    {
        $from = $f->dateFrom.' 00:00:00';
        $to = $f->dateTo.' 23:59:59';

        $polls = AgentStateTransition::where('employee_id', $f->employeeId)
            ->whereBetween('transition_time', [$from, $to])
            ->count();

        if ($polls === 0) {
            return StateDistributionResult::empty();
        }

        $metrics = $this->metrics->execute($f->employeeId, CarbonImmutable::parse($from), CarbonImmutable::parse($to));
        $sessions = $this->sessions->execute($f->employeeId, CarbonImmutable::parse($from), CarbonImmutable::parse($to));

        return new StateDistributionResult(
            buckets: [
                'TALKING' => $metrics['talking_seconds'],
                'HOLD' => $metrics['hold_seconds'],
                'WORK' => $metrics['work_seconds'],
                'READY' => $metrics['ready_seconds'],
                'NOT_READY' => $metrics['not_ready_seconds'],
            ],
            byReason: $this->reasonsFor($f, [$f->employeeId]),
            sessions: $sessions,
            disconnections: [
                'observed' => $metrics['disconnections_observed'],
                'unexpected' => null,
                'note' => 'Sin telemetría de plataforma: inesperadas no computables.',
            ],
            quality: [
                'incompleteSessions' => $metrics['incomplete_sessions'],
                'gaps' => $metrics['quality']['has_gaps'],
                'readyMissing' => $metrics['quality']['ready_missing'],
            ],
            dataAvailable: true,
        );
    }

    private function forAggregate(BiFilterDTO $f): StateDistributionResult
    {
        $fromDim = (int) str_replace('-', '', $f->dateFrom);
        $toDim = (int) str_replace('-', '', $f->dateTo);

        $facts = DB::table('fact_agent_interval')
            ->whereBetween('dim_date_id', [$fromDim, $toDim])
            ->when($f->teamId !== null, fn ($q) => $q->where('dim_team_id', $f->teamId))
            ->when($f->organizationalUnitId !== null, fn ($q) => $q->where('organizational_unit_id', $f->organizationalUnitId));

        if ((clone $facts)->count() === 0) {
            return StateDistributionResult::empty();
        }

        $row = (clone $facts)->selectRaw('COALESCE(SUM(talk_seconds),0) as talk, COALESCE(SUM(hold_seconds),0) as hold, COALESCE(SUM(wrap_seconds),0) as wrap, COALESCE(SUM(ready_seconds),0) as ready, COALESCE(SUM(not_ready_seconds),0) as not_ready')->first();

        $employeeIds = $this->employeesInScope($f);

        return new StateDistributionResult(
            buckets: [
                'TALKING' => (int) $row->talk,
                'HOLD' => (int) $row->hold,
                'WORK' => (int) $row->wrap,
                'READY' => (int) $row->ready,
                'NOT_READY' => (int) $row->not_ready,
            ],
            byReason: $this->reasonsFor($f, $employeeIds),
            sessions: [],
            disconnections: [
                'observed' => $this->logoutCount($f, $employeeIds),
                'unexpected' => null,
                'note' => 'Sin telemetría de plataforma: inesperadas no computables.',
            ],
            quality: ['incompleteSessions' => null, 'gaps' => null, 'readyMissing' => ((int) $row->ready) === 0],
            dataAvailable: true,
        );
    }

    /**
     * @return array<int, int>|null
     */
    private function employeesInScope(BiFilterDTO $f): ?array
    {
        if ($f->teamId !== null) {
            $historic = TeamMember::where('team_id', $f->teamId)
                ->whereDate('joined_at', '<=', $f->dateTo)
                ->where(fn ($q) => $q->whereNull('left_at')->orWhereDate('left_at', '>', $f->dateFrom))
                ->pluck('employee_id')->all();
            $current = Employee::where('team_id', $f->teamId)->pluck('id')->all();

            return array_values(array_unique(array_merge($historic, $current)));
        }

        if ($f->organizationalUnitId !== null) {
            return EmployeeOrganizationalAssignment::where('organizational_unit_id', $f->organizationalUnitId)
                ->whereDate('valid_from', '<=', $f->dateTo)
                ->where(fn ($q) => $q->whereNull('valid_until')->orWhereDate('valid_until', '>', $f->dateFrom))
                ->pluck('employee_id')->all();
        }

        return null;
    }

    private function reasonsFor(BiFilterDTO $f, ?array $employeeIds): array
    {
        return AgentStateTransition::query()
            ->select('reason_code', DB::raw('COUNT(*) as events'))
            ->whereBetween('transition_time', [$f->dateFrom.' 00:00:00', $f->dateTo.' 23:59:59'])
            ->whereIn('agent_state', ['NOT_READY', 'LOGOUT'])
            ->whereNotNull('reason_code')
            ->when($employeeIds !== null, fn ($q) => $q->whereIn('employee_id', $employeeIds))
            ->groupBy('reason_code')
            ->orderByDesc('events')
            ->limit(10)
            ->get()
            ->map(fn ($r) => ['reasonCode' => $r->reason_code, 'events' => (int) $r->events])
            ->all();
    }

    private function logoutCount(BiFilterDTO $f, ?array $employeeIds): int
    {
        return AgentStateTransition::query()
            ->whereBetween('transition_time', [$f->dateFrom.' 00:00:00', $f->dateTo.' 23:59:59'])
            ->where('agent_state', 'LOGOUT')
            ->when($employeeIds !== null, fn ($q) => $q->whereIn('employee_id', $employeeIds))
            ->count();
    }
}
