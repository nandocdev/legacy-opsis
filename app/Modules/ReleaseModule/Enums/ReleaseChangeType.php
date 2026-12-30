<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Enums;

enum ReleaseChangeType: string
{
    case Feature = 'feature';
    case Improvement = 'improvement';
    case Fix = 'fix';
    case Technical = 'technical';

    public function label(): string
    {
        return match ($this) {
            self::Feature => 'Nuevas funcionalidades',
            self::Improvement => 'Mejoras',
            self::Fix => 'Correcciones',
            self::Technical => 'Cambios técnicos',
        };
    }

    public function singularLabel(): string
    {
        return match ($this) {
            self::Feature => 'novedad',
            self::Improvement => 'mejora',
            self::Fix => 'corrección',
            self::Technical => 'cambio técnico',
        };
    }

    public function pluralLabel(int $count): string
    {
        if ($count === 1) {
            return $this->singularLabel();
        }

        return match ($this) {
            self::Feature => 'novedades',
            self::Improvement => 'mejoras',
            self::Fix => 'correcciones',
            self::Technical => 'cambios técnicos',
        };
    }

    public function isUserVisible(): bool
    {
        return $this !== self::Technical;
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Feature => 'blue',
            self::Improvement => 'green',
            self::Fix => 'amber',
            self::Technical => 'zinc',
        };
    }
}
