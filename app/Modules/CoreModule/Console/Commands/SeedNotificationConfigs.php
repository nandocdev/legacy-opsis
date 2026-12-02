<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Console\Commands;

use App\Modules\CoreModule\Models\NotificationConfig;
use App\Shared\Enums\NotificationType;
use Illuminate\Console\Command;

final class SeedNotificationConfigs extends Command
{
    protected $signature = 'notifications:seed-configs';

    protected $description = 'Crea o actualiza las configuraciones predeterminadas de notificaciones';

    public function handle(): int
    {
        $this->info('Sembrando configuraciones de notificaciones...');

        $defaults = [
            NotificationType::ShiftSwapRequested->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'swap_recipient',
            ],
            NotificationType::ShiftSwapAccepted->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'swap_requester',
            ],
            NotificationType::ShiftSwapApproved->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'both_parties',
            ],
            NotificationType::ShiftSwapRejected->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'both_parties',
            ],
            NotificationType::ShiftSwapCancelled->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'swap_recipient',
            ],
            NotificationType::ShiftSwapRevoked->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'both_parties',
            ],
            NotificationType::LeaveRequestCreated->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'manager',
            ],
            NotificationType::LeaveRequestDecision->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'employee',
            ],
            NotificationType::SchedulePublished->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'all_agents',
            ],
            NotificationType::ScheduleUpdated->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'affected_employee',
            ],
            NotificationType::IntradayActivity->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'affected_employee',
            ],
            NotificationType::AttendanceIncident->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'employee',
            ],
            NotificationType::AdherenceAlert->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'manager',
            ],
            NotificationType::AgentNoLogin->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'manager',
            ],
            NotificationType::AgentBreakExceeded->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'manager',
            ],
            NotificationType::AgentLunchExceeded->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'manager',
            ],
            NotificationType::AgentUnexpectedLogout->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'manager',
            ],
            NotificationType::AgentUpcomingShiftReminder->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'employee',
            ],
            NotificationType::WorkflowSubmitted->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'approver',
            ],
            NotificationType::CoachingScheduled->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'employee',
            ],
            NotificationType::CoachingCompleted->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'employee',
            ],
            NotificationType::CommitmentAssigned->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'employee',
            ],
            NotificationType::ImprovementPlanCreated->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'employee',
            ],
            NotificationType::EvaluationCreated->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'employee',
            ],
            NotificationType::SyncFailed->value => [
                'channels' => ['database', 'broadcast'],
                'recipient_type' => 'specific_users',
            ],
        ];

        $count = 0;

        foreach (NotificationType::cases() as $type) {
            $config = $defaults[$type->value] ?? [];
            $label = match ($type) {
                NotificationType::ShiftSwapRequested => 'Intercambio de Turno Solicitado',
                NotificationType::ShiftSwapAccepted => 'Intercambio Aceptado por Compañero',
                NotificationType::ShiftSwapApproved => 'Intercambio Aprobado por WFM',
                NotificationType::ShiftSwapRejected => 'Intercambio Rechazado',
                NotificationType::ShiftSwapCancelled => 'Intercambio Cancelado',
                NotificationType::ShiftSwapRevoked => 'Intercambio Revocado por WFM',
                NotificationType::LeaveRequestCreated => 'Solicitud de Permiso Creada',
                NotificationType::LeaveRequestDecision => 'Respuesta a Solicitud de Permiso',
                NotificationType::SchedulePublished => 'Horario Semanal Publicado',
                NotificationType::ScheduleUpdated => 'Modificación de Horario',
                NotificationType::IntradayActivity => 'Asignación de Actividad Intradía',
                NotificationType::AttendanceIncident => 'Incidencia de Asistencia',
                NotificationType::AdherenceAlert => 'Alerta de Adherencia',
                NotificationType::AgentNoLogin => 'Agente sin Conexión',
                NotificationType::AgentBreakExceeded => 'Descanso Excedido',
                NotificationType::AgentLunchExceeded => 'Almuerzo Excedido',
                NotificationType::AgentUnexpectedLogout => 'Desconexión Inesperada',
                NotificationType::AgentUpcomingShiftReminder => 'Recordatorio de Turno Próximo',
                NotificationType::WorkflowSubmitted => 'Solicitud de Workflow Enviada',
                NotificationType::EvaluationCreated => 'Evaluación de Calidad Realizada',
                NotificationType::CoachingScheduled => 'Coaching Programado',
                NotificationType::CoachingCompleted => 'Coaching Realizado',
                NotificationType::CommitmentAssigned => 'Compromiso de Mejora Asignado',
                NotificationType::ImprovementPlanCreated => 'Plan de Mejora Creado',
                NotificationType::SyncFailed => 'Fallo de Sincronización',
            };

            $configModel = NotificationConfig::query()->firstOrNew(['event_type' => $type->value]);
            $configModel->label = $label;
            $configModel->channels = $config['channels'] ?? ['database', 'broadcast'];
            $configModel->recipient_type = $config['recipient_type'] ?? null;
            if (! $configModel->exists) {
                $configModel->is_enabled = true;
            }
            $configModel->save();

            $count++;
        }

        $this->info("{$count} configuraciones de notificación creadas/actualizadas.");

        return self::SUCCESS;
    }
}
