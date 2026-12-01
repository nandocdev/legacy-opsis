<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetMovementType: string
{
    case Registered = 'registered';
    case Assigned = 'assigned';
    case Returned = 'returned';
    case Transferred = 'transferred';
    case LocationChanged = 'location_changed';
    case CustodianChanged = 'custodian_changed';
    case StatusChanged = 'status_changed';
    case ConditionChanged = 'condition_changed';
    case DocumentAttached = 'document_attached';
    case MaintenanceReceived = 'maintenance_received';
    case MaintenanceClosed = 'maintenance_closed';
    case Disposed = 'disposed';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Registro inicial',
            self::Assigned => 'Asignación',
            self::Returned => 'Devolución',
            self::Transferred => 'Transferencia',
            self::LocationChanged => 'Cambio de ubicación',
            self::CustodianChanged => 'Cambio de custodio',
            self::StatusChanged => 'Cambio de estado',
            self::ConditionChanged => 'Cambio de condición',
            self::DocumentAttached => 'Documentación vinculada',
            self::MaintenanceReceived => 'Recepción a mantenimiento',
            self::MaintenanceClosed => 'Cierre de mantenimiento',
            self::Disposed => 'Baja patrimonial',
            self::Other => 'Otro',
        };
    }
}
