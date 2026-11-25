<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum FormStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Published = 'published';
    case Obsolete = 'obsolete';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::InReview => 'En revisión',
            self::Published => 'Publicado',
            self::Obsolete => 'Obsoleto',
            self::Archived => 'Archivado',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::InReview], true);
    }
}
