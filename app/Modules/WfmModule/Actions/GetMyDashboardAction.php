<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Actions;

use App\Modules\OperationsModule\Actions\GetEmployeePerformanceAction;
use App\Modules\OperationsModule\Services\AgentPerformanceService;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Models\CoachingSession;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\WfmModule\DTOs\MyDashboardDTO;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Shared\Contracts\Employees\EmployeeInterface;
use Carbon\Carbon;

/**
 * Agrega métricas personales del colaborador (solo lectura).
 * Reutiliza AgentPerformanceService + consultas directas acotadas al employee_id.
 */
final class GetMyDashboardAction
{
    public function __construct(
        private readonly AgentPerformanceService $performanceService,
        private readonly GetEmployeePerformanceAction $dayPerformance,
    ) {}

    public function execute(EmployeeInterface $employee, int $days = 30): MyDashboardDTO
    {
        $employeeId = $employee->getId();
        $today = Carbon::today();

        $perf = $this->performanceService->getPerformance($employee, $days);
        $todayData = $this->dayPerformance->execute($employee, $today)->toArray();

        $trend = array_map(fn (array $d) => [
            'date' => $d['date'],
            'adherence' => $d['metrics']['productivity_percentage'] ?? 0,
            'calls' => array_sum(array_column($d['queues'] ?? [], 'total_calls')),
            'aht' => $this->avgAht($d['queues'] ?? []),
            'connected' => $d['metrics']['total_connected_minutes'] ?? 0,
        ], $perf->days);

        $kpis = $this->buildKpis($perf->summary, $perf->days, $employeeId, $today);

        return new MyDashboardDTO(
            today: $this->buildToday($todayData),
            kpis: $kpis,
            trend: $trend,
            week: $this->upcomingWeek($employeeId),
            leaves: $this->leaves($employeeId),
            quality: $this->quality($employeeId, $kpis['calidad_promedio']),
        );
    }

    private function buildToday(array $day): array
    {
        return [
            'date' => $day['date'] ?? Carbon::today()->toDateString(),
            'scheduled_entry' => $day['attendance']['scheduled_entry'] ?? null,
            'scheduled_exit' => $day['attendance']['scheduled_exit'] ?? null,
            'actual_entry' => $day['attendance']['actual_entry'] ?? null,
            'entry_status' => $day['attendance']['status'] ?? 'sin_programacion',
            'productivity' => $day['metrics']['productivity_percentage'] ?? 0,
            'connected_minutes' => $day['metrics']['total_connected_minutes'] ?? 0,
            'scheduled_minutes' => $day['metrics']['total_scheduled_minutes'] ?? 0,
            'calls' => array_sum(array_column($day['queues'] ?? [], 'total_calls')),
            'aht' => $this->avgAht($day['queues'] ?? []),
        ];
    }

    private function buildKpis(array $summary, array $days, int $employeeId, Carbon $today): array
    {
        $withSchedule = array_filter($days, fn ($d) => ($d['metrics']['total_scheduled_minutes'] ?? 0) > 0);
        $present = array_filter($withSchedule, fn ($d) => in_array($d['attendance']['status'] ?? '', ['puntual', 'tardanza', 'temprano'], true));
        $asistencia = count($withSchedule) > 0 ? round(count($present) / count($withSchedule) * 100, 1) : 0;

        $from = $today->copy()->subDays(30);
        $ausentismo = (int) LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->where('status', 'approved')
            ->where('start_time', '>=', $from)
            ->count();

        $calidad = (float) Evaluation::query()
            ->where('employee_id', $employeeId)
            ->where('dteval', '>=', $from->toDateString())
            ->whereNotNull('score_final')
            ->avg('score_final');

        return [
            'adherencia_pct' => $summary['avg_adherence'] ?? 0,
            'asistencia_pct' => $asistencia,
            'ausentismo_dias' => $ausentismo,
            'productividad_pct' => $summary['avg_occupancy'] ?? 0,
            'total_llamadas' => $summary['total_calls'] ?? 0,
            'aht_segundos' => $summary['avg_aht_seconds'] ?? 0,
            'calidad_promedio' => round($calidad, 1),
        ];
    }

    private function upcomingWeek(int $employeeId): array
    {
        $today = Carbon::today();

        return WeeklyScheduleAssignment::query()
            ->with(['schedule', 'weeklySchedule'])
            ->where('employee_id', $employeeId)
            ->whereHas('weeklySchedule', fn ($q) => $q
                ->where('week_end_date', '>=', $today->toDateString()))
            ->orderBy('day_of_week')
            ->limit(7)
            ->get()
            ->map(fn ($a) => [
                'day' => $a->day_of_week,
                'date' => $a->date?->toDateString(),
                'start' => $a->start_time?->format('H:i'),
                'end' => $a->end_time?->format('H:i'),
            ])
            ->all();
    }

    private function leaves(int $employeeId): array
    {
        $pendientes = (int) LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->where('status', 'pending')
            ->count();

        $recientes = LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->orderByDesc('start_time')
            ->limit(5)
            ->get(['type', 'start_time', 'end_time', 'status'])
            ->map(fn ($l) => [
                'type' => $l->type,
                'start' => $l->start_time?->toDateTimeString(),
                'end' => $l->end_time?->toDateTimeString(),
                'status' => $l->status,
            ])
            ->all();

        return ['pendientes' => $pendientes, 'recientes' => $recientes];
    }

    private function quality(int $employeeId, float $promedio): array
    {
        $from = Carbon::today()->subDays(30)->toDateString();

        $ultimas = Evaluation::query()
            ->where('employee_id', $employeeId)
            ->orderByDesc('dteval')
            ->limit(3)
            ->get(['dteval', 'score_final', 'classification', 'has_redflag'])
            ->map(fn ($e) => [
                'date' => $e->dteval?->toDateString(),
                'score' => $e->score_final,
                'classification' => $e->classification,
                'red_flag' => (bool) $e->has_redflag,
            ])
            ->all();

        $periodEvaluations = Evaluation::query()
            ->where('employee_id', $employeeId)
            ->where('dteval', '>=', $from)
            ->get(['has_redflag']);

        return [
            'promedio' => $promedio,
            'total' => $periodEvaluations->count(),
            'red_flags' => $periodEvaluations->where('has_redflag', true)->count(),
            'coaching_pendiente' => (int) CoachingSession::query()
                ->where('employee_id', $employeeId)
                ->whereIn('status', [CoachingStatus::Pending, CoachingStatus::Scheduled, CoachingStatus::FollowUpPending])
                ->count(),
            'ultimas' => $ultimas,
        ];
    }

    private function avgAht(array $queues): int
    {
        $calls = array_sum(array_column($queues, 'total_calls'));
        if ($calls === 0) {
            return 0;
        }
        $handling = array_sum(array_map(fn ($q) => ($q['avg_handle_time'] ?? 0) * ($q['total_calls'] ?? 0), $queues));

        return (int) round($handling / $calls);
    }
}
