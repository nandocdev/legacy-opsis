<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Listeners\Operations;

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\RecipientReferences;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\DTOs\RegisterNotificationResult;
use App\Modules\PersonnelModule\Models\Employee;
use App\Shared\Enums\NotificationType;
use App\Shared\Events\AlertTriggered;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

// NTF-026: Adaptador AlertTriggered (punto real: BaseAlertEvaluator::trigger) → NotificationModule.
// Reutiliza destinatarios reales del motor de alertas: manager/supervisor del empleado + roles de escalamiento.
class NotifyOperationalAlertListener implements ShouldQueue
{
    public bool $afterCommit = true;

    public function __construct(
        private readonly RegisterNotificationAction $register,
    ) {}

    public function handle(AlertTriggered $event): RegisterNotificationResult
    {
        $alertEvent = $event->alertEvent->loadMissing(['rule']);
        $rule = $event->rule;
        $employee = $this->resolveEmployee($alertEvent);

        $type = NotificationType::tryFrom($rule->event_type);
        if ($type === null) {
            Log::warning('NotifyOperationalAlert: tipo de alerta sin mapeo en NotificationType.', [
                'alert_event_id' => $alertEvent->id,
                'rule_event_type' => $rule->event_type,
            ]);

            // Fallback conservador: no inventar tipo; usar AdherenceAlert solo si es adherence.
            // Sin tipo válido no se puede registrar por contrato de RegisterNotificationRequest.
            throw new \InvalidArgumentException("NotificationType no soportado para alerta: {$rule->event_type}");
        }

        $references = $this->resolveReferences($employee, $rule->escalation_roles ?? []);

        if ($references->isEmpty()) {
            Log::warning('NotifyOperationalAlert: alerta sin destinatarios resolubles.', [
                'alert_event_id' => $alertEvent->id,
                'rule_event_type' => $rule->event_type,
            ]);
        }

        $employeeName = $employee !== null ? trim("{$employee->first_name} {$employee->last_name}") : null;

        return $this->register->execute(RegisterNotificationRequest::fromArray([
            'type' => $type->value,
            'source_module' => 'operations',
            'event_type' => 'AlertTriggered',
            'event_key' => "operational-alert-triggered:{$alertEvent->id}",
            'event_id' => (string) $alertEvent->id,
            'references' => $references,
            'channels' => ['webex'],
            'context' => [
                'alert_event_id' => $alertEvent->id,
                'alert_rule_id' => $rule->id,
                'rule_event_type' => $rule->event_type,
                'rule_label' => $rule->label,
                'employee_id' => $alertEvent->employee_id,
                'employee_name' => $employeeName,
                'message' => $alertEvent->message,
                'level' => $alertEvent->level,
                'action_url' => $event->data['actionUrl'] ?? '/operations/realtime',
            ],
            'severity' => $this->severity($alertEvent->level),
            'occurred_at' => $alertEvent->first_triggered_at?->toIso8601String(),
        ]));
    }

    /**
     * @param  array<int, string>|array<string>  $escalationRoles
     */
    private function resolveReferences(mixed $employee, array $escalationRoles): RecipientReferences
    {
        $userIds = [];
        $employeeIds = [];

        $manager = $employee?->manager ?? $employee?->team?->supervisor;
        if ($manager !== null) {
            $employeeIds[] = (int) $manager->id;
        }

        if ($escalationRoles !== []) {
            $roleUsers = User::role($escalationRoles)->pluck('id')->all();
            foreach ($roleUsers as $id) {
                $userIds[] = (int) $id;
            }
        }

        return new RecipientReferences(
            userIds: array_values(array_unique($userIds)),
            employeeIds: array_values(array_unique($employeeIds)),
        );
    }

    private function severity(string $level): string
    {
        return match ($level) {
            'critical' => 'critical',
            'warning' => 'warning',
            default => 'info',
        };
    }

    // alert_events.employee_id tiene FK a users en esquema actual, pero el dominio
    // lo trata como empleado; resolvemos de forma robusta sin cambiar esquema.
    private function resolveEmployee(mixed $alertEvent): ?Employee
    {
        $id = $alertEvent->employee_id;

        if ($id === null) {
            return null;
        }

        $byUser = Employee::query()->with(['manager', 'team'])->where('user_id', $id)->first();

        return $byUser ?? Employee::query()->with(['manager', 'team'])->find($id);
    }
}
