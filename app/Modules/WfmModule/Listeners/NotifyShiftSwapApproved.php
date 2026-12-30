<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Listeners;

use App\Modules\CoreModule\Models\User;
use App\Modules\WfmModule\Mail\ShiftSwapApprovedMail;
use App\Modules\WfmModule\Notifications\ShiftSwapApprovedNotification;
use App\Shared\DTOs\NotificationDTO;
use App\Shared\Enums\NotificationType;
use App\Shared\Events\ShiftSwapApproved;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotifyShiftSwapApproved implements ShouldQueue
{
    public function handle(ShiftSwapApproved $event): void
    {
        $request = $event->shiftSwap?->loadMissing([
            'requester.employee.manager.user',
            'recipient.employee.manager.user',
        ]);
        $approver = User::with('employee')->find($event->approverId)?->employee;

        if (! $request || ! $approver) {
            return;
        }

        // 1. Recopilar destinatarios (Employee models)
        $recipients = collect();

        // Solicitante y su Jefe
        if ($requesterEmployee = $request->requester?->employee) {
            $recipients->push($requesterEmployee);
            if ($requesterEmployee->manager) {
                $recipients->push($requesterEmployee->manager);
            }
        }

        // Receptor y su Jefe
        if ($recipientEmployee = $request->recipient?->employee) {
            $recipients->push($recipientEmployee);
            if ($recipientEmployee->manager) {
                $recipients->push($recipientEmployee->manager);
            }
        }

        // El WFM que aprueba
        $recipients->push($approver);

        // Eliminar duplicados y asegurar que tengan email
        $recipients = $recipients->unique('id')->filter(fn ($e) => ! empty($e->email));

        $dateRange = $request->start_date->format('d/m/Y');
        if ($request->end_date && $request->end_date->gt($request->start_date)) {
            $dateRange .= ' al '.$request->end_date->format('d/m/Y');
        }

        // 2. Enviar Notificaciones (App) y Correos
        foreach ($recipients as $recipient) {
            // Notificación interna (solo para usuarios del sistema)
            if ($recipient->user) {
                try {
                    $dto = new NotificationDTO(
                        title: 'Intercambio aprobado',
                        message: "El cambio de turno para el periodo {$dateRange} ha sido procesado.",
                        summary: 'El cambio de turno fue procesado exitosamente.',
                        actionUrl: route('schedules.my-schedule'),
                        icon: 'check-circle',
                        level: 'success',
                        notificationType: NotificationType::ShiftSwapApproved->value,
                        facts: [
                            ['label' => 'Periodo', 'value' => $dateRange],
                            ['label' => 'Estado', 'value' => 'Completado'],
                        ],
                        recommendation: 'No se requiere ninguna acción adicional.',
                        resourceType: 'shift_swap',
                        resourceId: (string) $request->id,
                    );
                    $recipient->user->notify(new ShiftSwapApprovedNotification($dto));
                } catch (\Throwable $e) {
                    Log::warning('Error al notificar aprobación de swap: '.$e->getMessage(), [
                        'recipient_id' => $recipient->id,
                        'request_id' => $request->id,
                    ]);
                }
            }

            // Enviar Correo Electrónico
            try {
                Mail::to($recipient->email)->send(new ShiftSwapApprovedMail($request, $approver, $recipient));
            } catch (\Throwable $e) {
                Log::warning('Error al enviar correo de aprobación de swap: '.$e->getMessage(), [
                    'recipient_id' => $recipient->id,
                    'request_id' => $request->id,
                ]);
            }
        }
    }
}
