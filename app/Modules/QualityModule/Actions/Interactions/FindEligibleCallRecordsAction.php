<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Interactions;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\QueueConfiguration;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class FindEligibleCallRecordsAction
{
    /**
     * @param  array{queue_id?: int|null, employee_id?: int|null, date_from?: string|null, date_to?: string|null, search?: string|null}  $filters
     */
    public function execute(array $filters = [], int $perPage = 15): LengthAwarePaginator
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

        $calls = CallRecord::query()
            ->with([
                'employee.team',
                'queue.channel',
                'caseSubtype',
            ])
            ->whereIn('queue_id', $eligibleQueueIds)
            ->whereHas('queue', fn ($queue) => $queue->where('is_quality_evaluable', true))
            ->whereNotNull('employee_id')
            ->whereNotNull('ivr_ended_at')
            ->whereNotIn('id', $evaluatedCallIds)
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
            })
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
}
