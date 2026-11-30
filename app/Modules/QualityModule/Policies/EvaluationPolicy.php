<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CalibrationParticipantStatus;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Services\QualityAccessService;

class EvaluationPolicy
{
    public function view(User $user, Evaluation $evaluation): bool
    {
        if ($evaluation->evaluation_purpose === EvaluationPurpose::Calibration) {
            return $this->viewCalibration($user, $evaluation);
        }

        $employee = $evaluation->employee;

        // Agente: solo puede consultar sus propias evaluaciones completadas.
        if ($employee?->user_id !== null && $employee->user_id === $user->id) {
            return $evaluation->status === EvaluationStatus::Completed;
        }

        if (! $user->hasPermissionTo('quality.evaluations.view')) {
            return false;
        }

        if ($this->hasGlobalScope($user)) {
            return true;
        }

        if ($evaluation->assigned_to === $user->id || ($evaluation->assigned_to === null && $evaluation->evaluator_id === $user->id)) {
            return true;
        }

        return $this->canAccessEmployee($user, $evaluation, includeSelf: false);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('quality.evaluations.create');
    }

    public function delete(User $user, Evaluation $evaluation): bool
    {
        if ($evaluation->evaluation_purpose === EvaluationPurpose::Calibration) {
            return false;
        }

        if ($evaluation->feedbacks()->exists() || $evaluation->calibrations()->exists()) {
            return false;
        }

        return $user->hasPermissionTo('quality.evaluations.delete')
            && ($this->hasGlobalScope($user) || $evaluation->evaluator_id === $user->id);
    }

    public function calibrate(User $user, Evaluation $evaluation): bool
    {
        return $evaluation->evaluation_purpose === EvaluationPurpose::Operational
            && $user->hasPermissionTo('quality.calibrations.create')
            && $evaluation->status === EvaluationStatus::Completed
            && $this->canAccessEmployee($user, $evaluation);
    }

    public function evaluate(User $user, Evaluation $evaluation): bool
    {
        if ($evaluation->evaluation_purpose === EvaluationPurpose::Calibration) {
            return $this->evaluateCalibration($user, $evaluation);
        }

        $ownerId = $evaluation->assigned_to ?? $evaluation->evaluator_id;

        return $user->hasPermissionTo('quality.evaluations.evaluate')
            && $evaluation->status->isEditable()
            && ($this->hasGlobalScope($user) || $ownerId === $user->id);
    }

    public function assign(User $user, Evaluation $evaluation): bool
    {
        if ($evaluation->evaluation_purpose === EvaluationPurpose::Calibration) {
            return false;
        }

        return $user->hasPermissionTo('quality.evaluations.assign')
            && $evaluation->status->isEditable()
            && ($this->hasGlobalScope($user)
                || $this->canAccessEmployee($user, $evaluation, includeSelf: false));
    }

    public function reopen(User $user, Evaluation $evaluation): bool
    {
        if ($evaluation->evaluation_purpose === EvaluationPurpose::Calibration) {
            return false;
        }

        return $user->hasPermissionTo('quality.evaluations.reopen')
            && $evaluation->status === EvaluationStatus::Completed
            && $this->canAccessEmployee($user, $evaluation);
    }

    public function review(User $user, Evaluation $evaluation): bool
    {
        if ($evaluation->evaluation_purpose === EvaluationPurpose::Calibration) {
            return false;
        }

        return $user->hasPermissionTo('quality.evaluations.review')
            && $evaluation->status === EvaluationStatus::Completed
            && $this->canAccessEmployee($user, $evaluation);
    }

    private function viewCalibration(User $user, Evaluation $evaluation): bool
    {
        if (! $user->hasAnyPermission(['quality.calibrations.view', 'quality.evaluations.view'])) {
            return false;
        }

        if ($this->hasGlobalScope($user) || $user->hasRole('auditor')) {
            return true;
        }

        $participant = $evaluation->calibrationParticipant()->with('session')->first();

        return $participant !== null
            && ($participant->user_id === $user->id
                || $participant->session?->facilitator_id === $user->id);
    }

    private function evaluateCalibration(User $user, Evaluation $evaluation): bool
    {
        if (! $evaluation->status->isEditable()) {
            return false;
        }

        $participant = $evaluation->calibrationParticipant()->with('session')->first();

        return $participant !== null
            && $participant->user_id === $user->id
            && $participant->status === CalibrationParticipantStatus::Assigned
            && $participant->session?->status === CalibrationSessionStatus::InProgress;
    }

    private function hasGlobalScope(User $user): bool
    {
        return app(QualityAccessService::class)->hasGlobalScope($user);
    }

    private function canAccessEmployee(User $user, Evaluation $evaluation, bool $includeSelf = true): bool
    {
        $employee = $evaluation->employee;

        if (! $employee) {
            return false;
        }

        if (! $includeSelf && $employee->user_id !== null && $employee->user_id === $user->id) {
            return false;
        }

        return app(QualityAccessService::class)->canAccessEmployee($user, $employee);
    }
}
