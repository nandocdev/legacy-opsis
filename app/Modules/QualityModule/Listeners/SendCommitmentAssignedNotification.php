<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Listeners;

use App\Modules\QualityModule\Events\CoachingCommitmentAssigned;
use App\Modules\QualityModule\Notifications\CoachingNotification;
use App\Shared\DTOs\NotificationDTO;
use App\Shared\Enums\NotificationType;

class SendCommitmentAssignedNotification
{
    public function handle(CoachingCommitmentAssigned $event): void
    {
        $commitment = $event->commitment;
        $commitment->loadMissing('owner', 'session', 'employee');

        if ($commitment->owner === null) {
            return;
        }

        $commitment->owner->notify(new CoachingNotification(new NotificationDTO(
            title: 'Compromiso de mejora asignado',
            message: "Se te asignó un compromiso con vencimiento {$commitment->due_date?->format('d/m/Y')}.",
            summary: $commitment->description,
            actionUrl: route('quality.coaching.show', $commitment->coaching_session_id),
            icon: 'clipboard-document-check',
            level: 'warning',
            notificationType: NotificationType::CommitmentAssigned->value,
            facts: [
                ['label' => 'Agente', 'value' => $commitment->employee?->full_name ?? '—'],
                ['label' => 'Vence', 'value' => $commitment->due_date?->format('d/m/Y') ?? '—'],
            ],
            resourceType: 'coaching_commitment',
            resourceId: (string) $commitment->id,
        )));
    }
}
