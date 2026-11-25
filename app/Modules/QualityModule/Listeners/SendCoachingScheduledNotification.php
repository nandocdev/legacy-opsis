<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Listeners;

use App\Modules\QualityModule\Events\CoachingSessionScheduled;
use App\Modules\QualityModule\Notifications\CoachingNotification;
use App\Shared\DTOs\NotificationDTO;
use App\Shared\Enums\NotificationType;

class SendCoachingScheduledNotification
{
    public function handle(CoachingSessionScheduled $event): void
    {
        $session = $event->session;
        $session->loadMissing('employee.user', 'owner');

        if ($session->employee?->user === null) {
            return;
        }

        $session->employee->user->notify(new CoachingNotification(new NotificationDTO(
            title: 'Coaching programado',
            message: "Se programó una sesión de coaching para el {$session->scheduled_at?->format('d/m/Y H:i')}.",
            summary: 'Revisa los acuerdos y compromisos de la sesión.',
            actionUrl: route('quality.coaching.show', $session->id),
            icon: 'academic-cap',
            level: 'info',
            notificationType: NotificationType::CoachingScheduled->value,
            facts: [
                ['label' => 'Responsable', 'value' => $session->owner?->name ?? '—'],
                ['label' => 'Fecha', 'value' => $session->scheduled_at?->format('d/m/Y H:i') ?? '—'],
            ],
            resourceType: 'coaching_session',
            resourceId: (string) $session->id,
        )));
    }
}
