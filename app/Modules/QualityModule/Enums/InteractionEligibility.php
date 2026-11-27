<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum InteractionEligibility: string
{
    case NotEligible = 'not_eligible';
    case Eligible = 'eligible';
    case AlreadySelected = 'already_selected';
    case InProgress = 'in_progress';
    case Evaluated = 'evaluated';
    case Excluded = 'excluded';

    public function label(): string
    {
        return match ($this) {
            self::NotEligible => 'No elegible',
            self::Eligible => 'Elegible',
            self::AlreadySelected => 'Ya seleccionado',
            self::InProgress => 'En proceso',
            self::Evaluated => 'Evaluado',
            self::Excluded => 'Excluido',
        };
    }
}
