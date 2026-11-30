<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Interactions;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\SamplingTarget;
use App\Modules\QualityModule\Services\QualityAccessService;
use App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class FindEligibleCallRecordsAction
{
    public function __construct(private QualityAccessService $access) {}

    /**
     * @param  array{queue_id?: int|null, employee_id?: int|null, date_from?: string|null, date_to?: string|null, search?: string|null}  $filters
     */
    public function execute(array $filters = [], int $perPage = 15, int|string|null $viewerId = null): LengthAwarePaginator
    {
        $calls = $this->buildQuery($filters, $viewerId)
            ->with([
                'employee.team',
                'queue.channel',
                'caseSubtype',
            ])
            ->orderByDesc('ivr_started_at')
            ->paginate($perPage);

        $configurations = QueueConfiguration::with('formVersion.form')
            ->whereIn('queue_id', $calls->pluck('queue_id')->unique())
            ->get()
            ->keyBy('queue_id');

        $calls->getCollection()->transform(function (CallRecord $call) use ($configurations) {
            $call->setAttribute(
                'quality_form_name',
                $configurations->get($call->queue_id)?->formVersion?->form?->name,
            );

            return $call;
        });

        return $calls;
    }

    /**
     * Construye la consulta centralizada de interacciones elegibles sin duplicar reglas.
     *
     * @param  array{queue_id?: int|null, employee_id?: int|null, date_from?: string|null, date_to?: string|null, search?: string|null}  $filters
     * @return Builder<CallRecord>
     */
    public function buildQuery(array $filters = [], int|string|null $viewerId = null): Builder
    {
        $today = now()->toDateString();

        $evaluatedCallIds = Evaluation::query()
            ->operational()
            ->whereNotNull('call_record_id')
            ->where('status', '!=', 'voided')
            ->whereNull('deleted_at')
            ->select('call_record_id');

        $eligibleQueueIds = QueueConfiguration::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('valid_from')->orWhere('valid_from', '<=', $today))
            ->where(fn ($query) => $query->whereNull('valid_to')->orWhere('valid_to', '>=', $today))
            ->whereHas('formVersion', fn ($formVersion) => $formVersion->where('status', 'published'))
            ->pluck('queue_id');

        [$excludedEmployeeIds, $excludedSubtypeIds, $excludedPhones] = $this->exclusionSets(
            isset($filters['queue_id']) && $filters['queue_id'] !== null ? [(int) $filters['queue_id']] : $eligibleQueueIds->all()
        );

        $visibleEmployeeIds = $this->visibleEmployeeIds($viewerId);

        return CallRecord::query()
            ->whereIn('queue_id', $eligibleQueueIds)
            ->whereHas('queue', fn ($queue) => $queue->where('is_quality_evaluable', true))
            ->whereNotNull('employee_id')
            ->whereNotNull('ivr_ended_at')
            ->whereNotNull('closed_at')
            ->where('status', 'closed')
            ->whereNotIn('id', $evaluatedCallIds)
            ->when($excludedEmployeeIds !== [], fn ($query) => $query->whereNotIn('employee_id', $excludedEmployeeIds))
            ->when($excludedSubtypeIds !== [], fn ($query) => $query->where(fn ($q) => $q->whereNull('case_subtype_id')->orWhereNotIn('case_subtype_id', $excludedSubtypeIds)))
            ->when($visibleEmployeeIds !== null, fn ($query) => $query->whereIn('employee_id', $visibleEmployeeIds))
            ->when($excludedPhones !== [], function ($query) use ($excludedPhones) {
                foreach ($excludedPhones as $fragment) {
                    $query->where('phone_number', 'not ilike', "%{$fragment}%");
                }
            })
            ->when($filters['queue_id'] ?? null, fn ($query, $queueId) => $query->where('queue_id', $queueId))
            ->when($filters['employee_id'] ?? null, fn ($query, $employeeId) => $query->where('employee_id', $employeeId))
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('ivr_started_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('ivr_started_at', '<=', $date))
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('phone_number', 'ilike', "%{$search}%")
                        ->orWhere('cisco_call_id', 'ilike', "%{$search}%")
                        ->orWhereHas('employee', function ($employee) use ($search) {
                            $employee->where('first_name', 'ilike', "%{$search}%")
                                ->orWhere('last_name', 'ilike', "%{$search}%")
                                ->orWhere('username', 'ilike', "%{$search}%")
                                ->orWhere('employee_number', 'ilike', "%{$search}%");
                        });
                });
            });
    }

    /**
     * @param  array<int>  $queueIds
     * @return array{array<int>, array<int>, array<string>}
     */
    private function exclusionSets(array $queueIds): array
    {
        if ($queueIds === []) {
            return [[], [], []];
        }

        $employeeIds = [];
        $subtypeIds = [];
        $phones = [];

        $targets = SamplingTarget::whereIn('queue_id', $queueIds)
            ->where('is_active', true)
            ->whereNotNull('exclusions')
            ->get(['exclusions']);

        foreach ($targets as $target) {
            $exclusions = $target->exclusions;

            if (! is_array($exclusions) || $exclusions === []) {
                continue;
            }

            $isAssoc = array_keys($exclusions) !== range(0, count($exclusions) - 1);

            if ($isAssoc) {
                foreach ((array) ($exclusions['employee_ids'] ?? []) as $id) {
                    $employeeIds[(int) $id] = (int) $id;
                }
                foreach ((array) ($exclusions['case_subtype_ids'] ?? []) as $id) {
                    $subtypeIds[(int) $id] = (int) $id;
                }
                foreach ((array) ($exclusions['phones'] ?? []) as $phone) {
                    $fragment = trim((string) $phone);
                    if ($fragment !== '') {
                        $phones[$fragment] = $fragment;
                    }
                }

                continue;
            }

            foreach ($exclusions as $entry) {
                $fragment = trim((string) $entry);
                if ($fragment !== '') {
                    $phones[$fragment] = $fragment;
                }
            }
        }

        return [array_values($employeeIds), array_values($subtypeIds), array_values($phones)];
    }

    /**
     * @return array<int>|null Null = sin filtro de scope.
     */
    private function visibleEmployeeIds(int|string|null $viewerId): ?array
    {
        if ($viewerId === null) {
            return null;
        }

        $user = User::find($viewerId);

        if ($user === null) {
            return [];
        }

        $scopeContext = app(OrganizationalScopeQueryInterface::class)->resolveContext((int) $user->id);

        if ($this->access->hasGlobalScope($user) || $scopeContext->allowsAll()) {
            return null;
        }

        $visibleIds = $this->access->employeesVisibleTo($user)->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($scopeContext->accessibleUnitIds !== []) {
            $assignmentQuery = app(EmployeeOrganizationalAssignmentQueryInterface::class);
            foreach ($scopeContext->accessibleUnitIds as $unitId) {
                $visibleIds = array_merge($visibleIds, $assignmentQuery->getEmployeeIdsByUnit((int) $unitId, false));
            }
        }

        return array_values(array_unique($visibleIds));
    }
}
