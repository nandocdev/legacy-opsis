<?php

declare(strict_types=1);

namespace App\Shared\Services;

use App\Modules\CoreModule\Models\NotificationConfig;
use App\Shared\DTOs\NotificationTypeMetadataDTO;
use App\Shared\Enums\NotificationType;
use App\Shared\Support\Cache\CachePolicyService;

class NotificationConfigService
{
    public function __construct(
        private readonly CachePolicyService $cachePolicy,
    ) {}

    public function isEnabled(string|NotificationType $eventType): bool
    {
        $config = $this->getConfig($eventType);

        return $config?->is_enabled ?? true;
    }

    public function getChannels(string|NotificationType $eventType): array
    {
        $config = $this->getConfig($eventType);

        return $config?->channels ?? ['database', 'broadcast'];
    }

    public function getConfig(string|NotificationType $eventType): ?NotificationConfig
    {
        $type = $eventType instanceof NotificationType ? $eventType->value : $eventType;

        return $this->cachePolicy->remember('core', 'config', "notification_config:{$type}", function () use ($type) {
            return NotificationConfig::where('event_type', $type)->first();
        });
    }

    public function getAllConfigs(): array
    {
        $dbConfigs = NotificationConfig::orderBy('label')->get()->keyBy('event_type');

        $all = [];
        foreach (NotificationType::cases() as $type) {
            $typeValue = $type->value;
            if (isset($dbConfigs[$typeValue])) {
                $all[] = $dbConfigs[$typeValue];
            } else {
                $all[] = new NotificationConfig([
                    'event_type' => $typeValue,
                    'label' => $this->defaultLabel($type),
                    'description' => $this->defaultDescription($type),
                    'is_enabled' => true,
                    'channels' => ['database', 'broadcast'],
                ]);
            }
        }

        return $all;
    }

    public function upsert(string $eventType, array $data): NotificationConfig
    {
        $this->cachePolicy->flushByPattern('core', 'config');

        $type = NotificationType::tryFrom($eventType);
        $defaults = $type ? [
            'label' => $this->defaultLabel($type),
            'description' => $this->defaultDescription($type),
            'channels' => ['database', 'broadcast'],
            'is_enabled' => true,
        ] : [
            'channels' => ['database', 'broadcast'],
            'is_enabled' => true,
        ];

        $existing = NotificationConfig::query()->where('event_type', $eventType)->first();

        if ($existing) {
            $existing->fill($data);
            $existing->save();

            return $existing;
        }

        return NotificationConfig::query()->create(array_merge($defaults, $data, [
            'event_type' => $eventType,
        ]));
    }

    /** @return array<int, NotificationTypeMetadataDTO> */
    public function catalog(): array
    {
        return array_map(fn (NotificationType $type) => $this->metadata($type), NotificationType::cases());
    }

    public function metadata(NotificationType $type): NotificationTypeMetadataDTO
    {
        return new NotificationTypeMetadataDTO(
            type: $type,
            code: $type->value,
            label: $this->defaultLabel($type),
            description: $this->defaultDescription($type),
            category: $this->category($type),
            suggestedSeverity: $this->suggestedSeverity($type),
            mandatory: $this->isMandatory($type),
            available: true,
        );
    }

    public function isMandatory(NotificationType $type): bool
    {
        return match ($type) {
            default => false,
        };
    }

    public function category(NotificationType $type): string
    {
        return match ($type) {
            NotificationType::ShiftSwapRequested,
            NotificationType::ShiftSwapAccepted,
            NotificationType::ShiftSwapApproved,
            NotificationType::ShiftSwapRejected,
            NotificationType::ShiftSwapRevoked,
            NotificationType::ShiftSwapCancelled => 'Intercambios de Turno',
            NotificationType::LeaveRequestCreated,
            NotificationType::LeaveRequestDecision => 'Solicitudes de Permiso',
            NotificationType::SchedulePublished,
            NotificationType::ScheduleUpdated,
            NotificationType::IntradayActivity => 'Horarios',
            NotificationType::AttendanceIncident,
            NotificationType::AdherenceAlert => 'Asistencia y Adherencia',
            NotificationType::AgentNoLogin,
            NotificationType::AgentBreakExceeded,
            NotificationType::AgentLunchExceeded,
            NotificationType::AgentUnexpectedLogout,
            NotificationType::AgentUpcomingShiftReminder => 'Agentes',
            NotificationType::EvaluationCreated,
            NotificationType::CoachingScheduled,
            NotificationType::CoachingCompleted,
            NotificationType::CommitmentAssigned,
            NotificationType::ImprovementPlanCreated => 'Calidad',
            NotificationType::WorkflowSubmitted => 'Workflows',
            NotificationType::SyncFailed => 'Sistema',
        };
    }

    public function suggestedSeverity(NotificationType $type): string
    {
        return match ($type) {
            NotificationType::ShiftSwapRejected,
            NotificationType::ShiftSwapRevoked,
            NotificationType::LeaveRequestDecision,
            NotificationType::AttendanceIncident,
            NotificationType::AdherenceAlert,
            NotificationType::AgentNoLogin,
            NotificationType::AgentBreakExceeded,
            NotificationType::AgentLunchExceeded,
            NotificationType::AgentUnexpectedLogout,
            NotificationType::SyncFailed => 'warning',
            default => 'info',
        };
    }

    public function defaultLabel(NotificationType $type): string
    {
        return match ($type) {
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
            NotificationType::EvaluationCreated => 'Evaluación de Calidad Realizada',
            NotificationType::CoachingScheduled => 'Coaching Programado',
            NotificationType::CoachingCompleted => 'Coaching Realizado',
            NotificationType::CommitmentAssigned => 'Compromiso de Mejora Asignado',
            NotificationType::ImprovementPlanCreated => 'Plan de Mejora Creado',
            NotificationType::WorkflowSubmitted => 'Solicitud de Workflow Enviada',
            NotificationType::SyncFailed => 'Fallo de Sincronización',
        };
    }

    public function defaultDescription(NotificationType $type): string
    {
        return match ($type) {
            NotificationType::ShiftSwapRequested => 'Cuando un agente solicita intercambiar su turno con otro compañero.',
            NotificationType::ShiftSwapAccepted => 'Cuando el compañero acepta el intercambio de turno propuesto.',
            NotificationType::ShiftSwapApproved => 'Cuando el equipo WFM aprueba el intercambio de turno.',
            NotificationType::ShiftSwapRejected => 'Cuando el intercambio de turno es rechazado (por compañero o WFM).',
            NotificationType::ShiftSwapCancelled => 'Cuando el solicitante cancela la solicitud de intercambio.',
            NotificationType::ShiftSwapRevoked => 'Cuando WFM revoca un intercambio de turno previamente aprobado.',
            NotificationType::LeaveRequestCreated => 'Cuando un agente crea una solicitud de permiso o vacaciones.',
            NotificationType::LeaveRequestDecision => 'Cuando un supervisor aprueba o rechaza una solicitud de permiso.',
            NotificationType::SchedulePublished => 'Cuando se publica el horario semanal para los agentes.',
            NotificationType::ScheduleUpdated => 'Cuando se modifica una asignación de horario existente.',
            NotificationType::IntradayActivity => 'Cuando se asigna una actividad intradía (break, coaching, capacitación).',
            NotificationType::AttendanceIncident => 'Cuando se registra una incidencia de asistencia (tardanza, ausencia).',
            NotificationType::AdherenceAlert => 'Cuando un agente se desvía de su horario planificado por más de 5 minutos.',
            NotificationType::AgentNoLogin => 'Cuando un agente no se conecta dentro del umbral esperado.',
            NotificationType::AgentBreakExceeded => 'Cuando un agente excede el tiempo permitido de descanso.',
            NotificationType::AgentLunchExceeded => 'Cuando un agente excede el tiempo permitido de almuerzo.',
            NotificationType::AgentUnexpectedLogout => 'Cuando un agente se desconecta inesperadamente durante su turno.',
            NotificationType::AgentUpcomingShiftReminder => 'Recordatorio previo al inicio del turno de un agente.',
            NotificationType::EvaluationCreated => 'Cuando se completa una evaluación de calidad de una llamada.',
            NotificationType::CoachingScheduled => 'Cuando se programa una sesión de coaching para un agente.',
            NotificationType::CoachingCompleted => 'Cuando se registra la realización de una sesión de coaching.',
            NotificationType::CommitmentAssigned => 'Cuando se asigna un compromiso de mejora a un responsable.',
            NotificationType::ImprovementPlanCreated => 'Cuando se crea un plan de mejora para un agente.',
            NotificationType::WorkflowSubmitted => 'Cuando se envía una solicitud de workflow para aprobación.',
            NotificationType::SyncFailed => 'Cuando falla una sincronización con CUIC, Finesse o UCCX.',
        };
    }
}
