<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Forms;

use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormVersion;
use InvalidArgumentException;

final class ValidateFormClassificationsAction
{
    /**
     * @param  array{label: string, min_score: int|string, max_score: int|string}|null  $candidate
     */
    public function execute(
        FormVersion $version,
        ?FormClassification $ignored = null,
        ?array $candidate = null,
    ): void {
        $rows = $version->classifications()
            ->when($ignored !== null, fn ($query) => $query->where('id', '!=', $ignored->id))
            ->get()
            ->map(fn (FormClassification $classification) => [
                'label' => $classification->label,
                'min_score' => $classification->min_score,
                'max_score' => $classification->max_score,
            ])
            ->values();

        if ($candidate !== null) {
            $rows->push([
                'label' => trim((string) $candidate['label']),
                'min_score' => (int) $candidate['min_score'],
                'max_score' => (int) $candidate['max_score'],
            ]);
        }

        if ($rows->isEmpty()) {
            return;
        }

        foreach ($rows as $row) {
            if ($row['label'] === '') {
                throw new InvalidArgumentException('Cada clasificación debe tener una etiqueta.');
            }

            if ($row['min_score'] < 0 || $row['max_score'] > 100 || $row['min_score'] > $row['max_score']) {
                throw new InvalidArgumentException(
                    "El rango de la clasificación {$row['label']} debe estar entre 0 y 100 y con mínimo menor o igual al máximo.",
                );
            }
        }

        if ($rows->pluck('label')->duplicates()->isNotEmpty()) {
            throw new InvalidArgumentException('Las etiquetas de clasificación no pueden repetirse dentro de la versión.');
        }

        $sorted = $rows->sortBy('min_score')->values();

        for ($index = 1; $index < $sorted->count(); $index++) {
            $previous = $sorted[$index - 1];
            $current = $sorted[$index];

            if ($current['min_score'] <= $previous['max_score']) {
                throw new InvalidArgumentException(
                    "Los rangos de clasificación {$previous['label']} y {$current['label']} se solapan.",
                );
            }
        }
    }
}
