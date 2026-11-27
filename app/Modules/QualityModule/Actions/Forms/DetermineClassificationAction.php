<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Forms;

use App\Modules\QualityModule\Models\FormClassification;
use Illuminate\Support\Collection;

final class DetermineClassificationAction
{
    /**
     * @param  Collection<int, FormClassification>|iterable<int, FormClassification>  $classifications
     */
    public function execute(iterable $classifications, int $score): ?FormClassification
    {
        return collect($classifications)
            ->sortBy('min_score')
            ->first(fn (FormClassification $classification) => $score >= $classification->min_score
                && $score <= $classification->max_score);
    }
}
