<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\DTOs;

// NTF-009: Referencias de destinatarios a resolver. Solo estrategias con respaldo
// en el esquema: usuarios explícitos, empleados (→ su User) y equipos (→ su supervisor).
// `notification_configs.recipient_type` son etiquetas descriptivas sin consumidor
// programático: no constituyen estrategia y quedan fuera.
readonly class RecipientReferences
{
    /**
     * @param  array<int>  $userIds
     * @param  array<int>  $employeeIds
     * @param  array<int>  $teamIds
     */
    public function __construct(
        public array $userIds = [],
        public array $employeeIds = [],
        public array $teamIds = [],
    ) {}

    public function isEmpty(): bool
    {
        return $this->userIds === [] && $this->employeeIds === [] && $this->teamIds === [];
    }
}
