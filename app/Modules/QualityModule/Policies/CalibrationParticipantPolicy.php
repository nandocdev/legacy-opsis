<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Services\QualityAccessService;

class CalibrationParticipantPolicy
{
    public function __construct(
        private readonly QualityAccessService $access,
    ) {}

    public function view(User $user, CalibrationParticipant $participant): bool
    {
        if ($participant->user_id === $user->id) {
            return true;
        }

        $session = $participant->relationLoaded('session')
            ? $participant->session
            : $participant->session()->first();

        if ($session === null) {
            return false;
        }

        return $user->hasPermissionTo('quality.calibrations.view')
            && ($this->access->hasGlobalScope($user)
                || $session->facilitator_id === $user->id
                || $this->access->canAccessEmployee(
                    $user,
                    $session->relationLoaded('employee') ? $session->employee : $session->employee()->first(),
                ));
    }

    public function update(User $user, CalibrationParticipant $participant): bool
    {
        return $this->manage($user, $participant);
    }

    public function remove(User $user, CalibrationParticipant $participant): bool
    {
        return $this->manage($user, $participant);
    }

    public function withdraw(User $user, CalibrationParticipant $participant): bool
    {
        if ($participant->user_id === $user->id) {
            $session = $participant->relationLoaded('session')
                ? $participant->session
                : $participant->session()->first();

            return $session?->status->isOpen() && $participant->canWithdraw();
        }

        return $this->manage($user, $participant);
    }

    private function manage(User $user, CalibrationParticipant $participant): bool
    {
        $session = $participant->relationLoaded('session')
            ? $participant->session
            : $participant->session()->first();

        if ($session === null || ! $user->hasPermissionTo('quality.calibrations.manage')) {
            return false;
        }

        return $this->access->hasGlobalScope($user)
            || $session->facilitator_id === $user->id
            || $this->access->canAccessEmployee(
                $user,
                $session->relationLoaded('employee') ? $session->employee : $session->employee()->first(),
            );
    }
}
