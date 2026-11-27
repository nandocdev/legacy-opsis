<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Enums;

enum OrganizationalUnitType: string
{
    case Directorate = 'directorate';
    case Department = 'department';
    case Unit = 'unit';
    case OperationalTeam = 'operational_team';

    public function label(): string
    {
        return match ($this) {
            self::Directorate => 'Dirección',
            self::Department => 'Departamento',
            self::Unit => 'Unidad',
            self::OperationalTeam => 'Equipo operativo',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
