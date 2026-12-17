<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FormStatus;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class FindCalibrationEligibleInteractionsAction
{
    /**
     * @param  array{search?: string|null, queue_id?: int|null, employee_id?: int|null, date_from?: string|null, date_to?: string|null}  $filters
     */
    public function execute(array $filters = [], ?User $viewer = null, int $perPage = 15): LengthAwarePaginator
    {
        $activeSources = CalibrationSession::query()
            ->whereNotIn('status', [
                CalibrationSessionStatus::Completed->value,
                CalibrationSessionStatus::Cancelled->value,
            ])
            ->whereNotNull('source_evaluation_id')
            ->select('source_evaluation_id');

        $query = Evaluation::query()
            ->operational()
            ->where('status', EvaluationStatus::Completed->value)
            ->where(fn ($query) => $query->whereNotNull('interaction_id')->orWhereNotNull('call_record_id'))
            ->whereNotNull('form_version_id')
            ->whereNotIn('id', $activeSources)
            ->whereHas('formVersion', fn ($formVersion) => $formVersion
                ->whereNotNull('published_at')
                ->whereIn('status', [
                    FormStatus::Published->value,
                    FormStatus::Obsolete->value,
                    FormStatus::Archived->value,
                ]))
            ->with([
                'employee.team',
                'queue.channel',
                'formVersion.form',
                'evaluator',
            ]);

        if ($viewer !== null) {
            $query->visibleTo($viewer);
        }

        $query->when($filters['queue_id'] ?? null, fn ($q, $queueId) => $q->where('queue_id', $queueId))
            ->when($filters['employee_id'] ?? null, fn ($q, $employeeId) => $q->where('employee_id', $employeeId))
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('dteval', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('dteval', '<=', $date))
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->whereHas('employee', fn ($employee) => $employee
                        ->where('first_name', 'ilike', "%{$search}%")
                        ->orWhere('last_name', 'ilike', "%{$search}%")
                        ->orWhere('username', 'ilike', "%{$search}%")
                        ->orWhere('employee_number', 'ilike', "%{$search}%"))
                        ->orWhereHas('queue', fn ($queue) => $queue->where('name', 'ilike', "%{$search}%"));

                    if (is_numeric($search)) {
                        $sub->orWhere('call_record_id', (int) $search);
                    }
                });
            });

        return $query->latest('dteval')->paginate($perPage);
    }
}
