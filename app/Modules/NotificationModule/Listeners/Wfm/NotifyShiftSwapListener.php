<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Listeners\Wfm;

use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\RecipientReferences;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\DTOs\RegisterNotificationResult;
use App\Modules\WfmModule\Models\ShiftSwapRequest;
use App\Shared\Enums\NotificationType;
use App\Modules\WfmModule\Events\ShiftSwapApproved;
use App\Modules\WfmModule\Events\ShiftSwapRequested;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

// NTF-022/023: Adaptador de eventos ShiftSwap → NotificationModule.
// Reutiliza reglas reales de WFM: solicitado notifica receptor (+supervisor de equipo
// del receptor, como en SendShiftSwapNotification); aprobado notifica involucrados.
class NotifyShiftSwapListener implements ShouldQueue
{
    public bool $afterCommit = true;

    public function __construct(
        private readonly RegisterNotificationAction $register,
    ) {}

    public function handleShiftSwapRequested(ShiftSwapRequested $event): RegisterNotificationResult
    {
        $swap = $this->loadSwap($event->shiftSwap->id ?? null);

        $references = $this->requestedReferences($swap);

        return $this->register->execute(RegisterNotificationRequest::fromArray([
            'type' => NotificationType::ShiftSwapRequested->value,
            'source_module' => 'wfm',
            'event_type' => 'ShiftSwapRequested',
            'event_key' => "shift-swap-requested:{$swap->id}",
            'event_id' => (string) $swap->id,
            'references' => $references,
            'channels' => ['webex'],
            'context' => $this->context($swap, 'pending'),
            'severity' => 'info',
            'occurred_at' => $swap->created_at?->toIso8601String(),
        ]));
    }

    public function handleShiftSwapApproved(ShiftSwapApproved $event): RegisterNotificationResult
    {
        $swap = $this->loadSwap($event->shiftSwap->id ?? null);

        $userIds = array_values(array_unique(array_filter([
            $swap->requester_id ? (int) $swap->requester_id : null,
            $swap->recipient_id ? (int) $swap->recipient_id : null,
        ])));

        if ($userIds === []) {
            Log::warning('NotifyShiftSwapListener: intercambio aprobado sin involucrados resolubles.', [
                'swap_id' => $swap->id,
            ]);
        }

        return $this->register->execute(RegisterNotificationRequest::fromArray([
            'type' => NotificationType::ShiftSwapApproved->value,
            'source_module' => 'wfm',
            'event_type' => 'ShiftSwapApproved',
            'event_key' => "shift-swap-approved:{$swap->id}",
            'event_id' => (string) $swap->id,
            'references' => new RecipientReferences(userIds: $userIds),
            'channels' => ['webex'],
            'context' => $this->context($swap, 'approved'),
            'severity' => 'info',
            'occurred_at' => now()->toIso8601String(),
        ]));
    }

    private function loadSwap(mixed $id): ShiftSwapRequest
    {
        return ShiftSwapRequest::query()
            ->with(['requester', 'recipient.employee.team'])
            ->findOrFail($id);
    }

    private function requestedReferences(ShiftSwapRequest $swap): RecipientReferences
    {
        $userIds = [];
        $teamIds = [];

        if ($swap->recipient_id) {
            $userIds[] = (int) $swap->recipient_id;
        }

        $recipientTeamId = $swap->recipient?->employee?->team_id;
        if ($recipientTeamId !== null) {
            $teamIds[] = (int) $recipientTeamId;
        }

        if ($userIds === [] && $teamIds === []) {
            Log::warning('NotifyShiftSwapListener: solicitud sin destinatario resoluble.', [
                'swap_id' => $swap->id,
            ]);
        }

        return new RecipientReferences(userIds: $userIds, teamIds: $teamIds);
    }

    /**
     * @return array<string, mixed>
     */
    private function context(ShiftSwapRequest $swap, string $status): array
    {
        $period = $swap->start_date?->format('d/m/Y');
        if ($swap->end_date && $swap->start_date && $swap->end_date->gt($swap->start_date)) {
            $period .= ' al '.$swap->end_date->format('d/m/Y');
        }

        return [
            'shift_swap_id' => $swap->id,
            'requester_name' => $swap->requester?->name,
            'recipient_name' => $swap->recipient?->name,
            'period' => $period,
            'start_date' => $swap->start_date?->toDateString(),
            'end_date' => $swap->end_date?->toDateString(),
            'status' => $status,
            'action_url' => route('schedules.swap-history'),
        ];
    }
}
