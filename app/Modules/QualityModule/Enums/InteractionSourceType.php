<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum InteractionSourceType: string
{
    case Acd = 'acd';
    case ManualClipWithAcd = 'manual_clip_with_acd';
    case ManualClipManualMetadata = 'manual_clip_manual_metadata';

    public function label(): string
    {
        return match ($this) {
            self::Acd => 'ACD automático',
            self::ManualClipWithAcd => 'Clip manual + metadata ACD',
            self::ManualClipManualMetadata => 'Clip manual + metadata manual',
        };
    }

    public function metadataSource(): string
    {
        return match ($this) {
            self::Acd, self::ManualClipWithAcd => 'acd',
            self::ManualClipManualMetadata => 'manual',
        };
    }
}
