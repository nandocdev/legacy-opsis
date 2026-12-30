<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Listeners;

use App\Modules\WfmModule\Notifications\SwapStatusChangedNotification;
use App\Shared\DTOs\NotificationDTO;
use App\Shared\Enums\NotificationType;
use App\Modules\WfmModule\Events\ShiftSwapRevoked;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class NotifyShiftSwapRevoked implements ShouldQueue
{
    public bool $afterCommit = true;

    public function handle(ShiftSwapRevoked $event): void
    {
        $request = $event->shiftSwap;

        if (! $request) {
            return;
        }

        $recipients = collect();

        if ($request->requester) {
            $recipients->push($request->requester);
            if ($request->requester->manager) {
                $recipients->push($request->requester->manager);
            }
        }

        if ($request->recipient) {
            $recipients->push($request->recipient);
            if ($request->recipient->manager) {
                $recipients->push($request->recipient->manager);
            }
        }

        $recipients = $recipients->unique('id')->filter(fn ($e) => ! empty($e->email));

        $dateRange = $request->start_date->format('d/m/Y');
        if ($request->end_date && $request->end_date->gt($request->start_date)) {
            $dateRange .= ' al '.$request->end_date->format('d/m/Y');
        }

        foreach ($recipients as $recipient) {
            if (! $recipient->user) {
                continue;
            }

            try {
                $dto = new NotificationDTO(
                    title: 'Intercambio revocado',
                    message: "El intercambio aprobado para el periodo {$dateRange} fue revocado por WFM. Se restauraron los turnos originales.",
                    summary: 'Un intercambio aprobado fue revocado; los horarios volvieron a su estado original.',
                    actionUrl: route('schedules.swap-history'),
                    icon: 'x-circle',
                    level: 'warning',
                    notificationType: NotificationType::ShiftSwapRevoked->value,
                    facts: [
                        ['label' => 'Periodo', 'value' => $dateRange],
                        ['label' => 'Estado', 'value' => 'Revocado'],
                        ['label' => 'Motivo', 'value' => $event->reason],
                    ],
                    recommendation: 'Verifique su horario actualizado en Mi Horario.',
                    resourceType: 'shift_swap',
                    resourceId: (string) $request->id,
                );
                $recipient->user->notify(new SwapStatusChangedNotification($dto));
            } catch (\Throwable $e) {
                Log::warning('Error al notificar revocación de swap: '.$e->getMessage(), [
                    'recipient_id' => $recipient->id,
                    'request_id' => $request->id,
                ]);
            }
        }
    }
}
