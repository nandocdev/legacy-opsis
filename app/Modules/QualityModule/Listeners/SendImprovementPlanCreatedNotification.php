<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Listeners;

use App\Modules\QualityModule\Events\ImprovementPlanCreated;
use App\Modules\QualityModule\Notifications\CoachingNotification;
use App\Shared\DTOs\NotificationDTO;
use App\Shared\Enums\NotificationType;

class SendImprovementPlanCreatedNotification
{
    public function handle(ImprovementPlanCreated $event): void
    {
        $plan = $event->plan;
        $plan->loadMissing('employee.user', 'owner');

        if ($plan->employee?->user === null) {
            return;
        }

        $plan->employee->user->notify(new CoachingNotification(new NotificationDTO(
            title: 'Plan de mejora creado',
            message: "Se creó un plan de mejora: {$plan->title}.",
            summary: $plan->objective,
            actionUrl: route('quality.coaching.plans.show', $plan->id),
            icon: 'arrow-trending-up',
            level: 'info',
            notificationType: NotificationType::ImprovementPlanCreated->value,
            facts: [
                ['label' => 'Responsable', 'value' => $plan->owner?->name ?? '—'],
                ['label' => 'Meta', 'value' => $plan->target_value ?? '—'],
            ],
            resourceType: 'improvement_plan',
            resourceId: (string) $plan->id,
        )));
    }
}
