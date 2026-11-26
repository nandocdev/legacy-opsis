<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Services\QualityAccessService;

class CalibrationSessionPolicy
{
    public function __construct(
        private readonly QualityAccessService $access,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('quality.calibrations.view');
    }

    public function view(User $user, CalibrationSession $session): bool
    {
        if (! $user->hasPermissionTo('quality.calibrations.view')) {
            return false;
        }

        if ($this->access->hasGlobalScope($user)) {
            return true;
        }

        if ($session->isVisibleTo($user)) {
            return true;
        }

        return $this->access->canAccessEmployee(
            $user,
            $session->relationLoaded('employee') ? $session->employee : $session->employee()->first(),
        );
    }

    public function create(User $user): bool
    {
        return $user->hasAnyPermission([
            'quality.calibrations.create',
            'quality.calibrations.manage',
        ]);
    }

    public function update(User $user, CalibrationSession $session): bool
    {
        return $this->manage($user, $session);
    }

    public function schedule(User $user, CalibrationSession $session): bool
    {
        return $this->manage($user, $session)
            && $session->status->isEditable();
    }

    public function start(User $user, CalibrationSession $session): bool
    {
        return $this->manage($user, $session)
            && in_array($session->status, [CalibrationSessionStatus::Draft, CalibrationSessionStatus::Scheduled], true);
    }

    public function cancel(User $user, CalibrationSession $session): bool
    {
        return $this->manage($user, $session) && $session->status->isOpen();
    }

    public function transitionToReviewing(User $user, CalibrationSession $session): bool
    {
        return $this->manage($user, $session)
            && in_array($session->status, [
                CalibrationSessionStatus::InProgress,
                CalibrationSessionStatus::Reviewing,
            ], true);
    }

    public function compare(User $user, CalibrationSession $session): bool
    {
        if (! $user->hasPermissionTo('quality.calibrations.compare')) {
            return false;
        }

        if (! in_array($session->status, [
            CalibrationSessionStatus::Reviewing,
            CalibrationSessionStatus::Completed,
        ], true)) {
            return false;
        }

        return $this->access->hasGlobalScope($user)
            || $session->facilitator_id === $user->id
            || $this->access->canAccessEmployee(
                $user,
                $session->relationLoaded('employee') ? $session->employee : $session->employee()->first(),
            );
    }

    public function discuss(User $user, CalibrationSession $session): bool
    {
        if (! $user->hasPermissionTo('quality.calibrations.discuss')
            || $session->status !== CalibrationSessionStatus::Reviewing) {
            return false;
        }

        if ($this->access->hasGlobalScope($user) || $session->facilitator_id === $user->id) {
            return true;
        }

        $participant = $session->participants()
            ->where('user_id', $user->id)
            ->where('status', '!=', 'withdrawn')
            ->first();

        return $participant !== null && $participant->role->canEvaluate();
    }

    public function resolve(User $user, CalibrationSession $session): bool
    {
        return $user->hasPermissionTo('quality.calibrations.resolve')
            && $session->status === CalibrationSessionStatus::Reviewing
            && $this->manage($user, $session);
    }

    public function manageAgreements(User $user, CalibrationSession $session): bool
    {
        return $user->hasPermissionTo('quality.calibrations.agreements.manage')
            && $session->status === CalibrationSessionStatus::Reviewing
            && $this->manage($user, $session);
    }

    public function manageRecommendations(User $user, CalibrationSession $session): bool
    {
        return $user->hasPermissionTo('quality.calibrations.recommendations.manage')
            && $session->status === CalibrationSessionStatus::Reviewing
            && $this->manage($user, $session);
    }

    public function recordStance(User $user, CalibrationSession $session, CalibrationParticipant $participant): bool
    {
        if (! $user->hasPermissionTo('quality.calibrations.discuss')
            || $session->status !== CalibrationSessionStatus::Reviewing) {
            return false;
        }

        if ($participant->calibration_session_id !== $session->id
            || $participant->status->value === 'withdrawn'
            || ! $participant->role->canEvaluate()) {
            return false;
        }

        if ($participant->user_id === $user->id) {
            return true;
        }

        return $user->hasPermissionTo('quality.calibrations.agreements.manage')
            && $this->manage($user, $session);
    }

    public function close(User $user, CalibrationSession $session): bool
    {
        return $user->hasPermissionTo('quality.calibrations.close')
            && in_array($session->status, [
                CalibrationSessionStatus::Reviewing,
                CalibrationSessionStatus::Completed,
            ], true)
            && $this->manage($user, $session);
    }

    public function viewResult(User $user, CalibrationSession $session): bool
    {
        if (! $user->hasPermissionTo('quality.calibrations.result.view')
            || $session->status !== CalibrationSessionStatus::Completed) {
            return false;
        }

        if ($this->access->hasGlobalScope($user)
            || $session->facilitator_id === $user->id
            || $session->hasParticipant($user->id)) {
            return true;
        }

        return $this->access->canAccessEmployee(
            $user,
            $session->relationLoaded('employee') ? $session->employee : $session->employee()->first(),
        );
    }

    public function addParticipant(User $user, CalibrationSession $session): bool
    {
        return $this->manage($user, $session) && $session->status->isEditable();
    }

    public function updateParticipant(User $user, CalibrationSession $session): bool
    {
        return $this->addParticipant($user, $session);
    }

    public function removeParticipant(User $user, CalibrationSession $session): bool
    {
        return $this->addParticipant($user, $session);
    }

    public function withdrawParticipant(User $user, CalibrationSession $session): bool
    {
        return $this->manage($user, $session) && $session->status->isOpen();
    }

    private function manage(User $user, CalibrationSession $session): bool
    {
        return $user->hasPermissionTo('quality.calibrations.manage')
            && ($this->access->hasGlobalScope($user)
                || $session->facilitator_id === $user->id
                || $this->access->canAccessEmployee(
                    $user,
                    $session->relationLoaded('employee') ? $session->employee : $session->employee()->first(),
                ));
    }
}
