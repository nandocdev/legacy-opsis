<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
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
