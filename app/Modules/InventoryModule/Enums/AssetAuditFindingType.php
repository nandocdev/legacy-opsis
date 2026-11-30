<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetAuditFindingType: string
{
    case OutOfScopeIdentified = 'out_of_scope_identified';
    case Unidentified = 'unidentified';
    case UnknownIdentification = 'unknown_identification';
    case PossibleDuplicate = 'possible_duplicate';

    public function label(): string
    {
        return match ($this) {
            self::OutOfScopeIdentified => 'Identificado fuera de alcance',
            self::Unidentified => 'Sin identificación verificable',
            self::UnknownIdentification => 'Identificación desconocida',
            self::PossibleDuplicate => 'Posible duplicidad',
        };
    }
}
