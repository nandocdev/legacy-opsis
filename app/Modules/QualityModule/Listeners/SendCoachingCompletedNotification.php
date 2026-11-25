<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Listeners;

use App\Modules\QualityModule\Events\CoachingSessionCompleted;
use App\Modules\QualityModule\Notifications\CoachingNotification;
use App\Shared\DTOs\NotificationDTO;
use App\Shared\Enums\NotificationType;

class SendCoachingCompletedNotification
{
    public function handle(CoachingSessionCompleted $event): void
    {
        $session = $event->session;
        $session->loadMissing('employee.user', 'owner', 'commitments');

        if ($session->employee?->user === null) {
            return;
        }

        $session->employee->user->notify(new CoachingNotification(new NotificationDTO(
            title: 'Sesión de coaching registrada',
            message: 'Tu sesión de coaching fue registrada. Revisa los compromisos acordados.',
            summary: "Compromisos abiertos: {$session->commitments->whereIn('status', ['pending', 'in_progress'])->count()}.",
            actionUrl: route('quality.coaching.show', $session->id),
            icon: 'academic-cap',
            level: 'info',
            notificationType: NotificationType::CoachingCompleted->value,
            facts: [
                ['label' => 'Responsable', 'value' => $session->owner?->name ?? '—'],
                ['label' => 'Fecha', 'value' => $session->completed_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i')],
            ],
            resourceType: 'coaching_session',
            resourceId: (string) $session->id,
        )));
    }
}
