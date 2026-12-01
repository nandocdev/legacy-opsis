<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetAuditItemResult: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case NotFound = 'not_found';
    case LocationMismatch = 'location_mismatch';
    case CustodianMismatch = 'custodian_mismatch';
    case ConditionMismatch = 'condition_mismatch';
    case IdentificationMismatch = 'identification_mismatch';
    case MultipleMismatches = 'multiple_mismatches';
    case RequiresReview = 'requires_review';
    case Unregistered = 'unregistered';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Verified => 'Verificado',
            self::NotFound => 'No localizado',
            self::LocationMismatch => 'Ubicación diferente',
            self::CustodianMismatch => 'Custodio diferente',
            self::ConditionMismatch => 'Condición diferente',
            self::IdentificationMismatch => 'Identificación diferente',
            self::MultipleMismatches => 'Múltiples diferencias',
            self::RequiresReview => 'Requiere revisión',
            self::Unregistered => 'No registrado',
        };
    }

    public function isDiscrepancy(): bool
    {
        return $this !== self::Pending && $this !== self::Verified;
    }
}
