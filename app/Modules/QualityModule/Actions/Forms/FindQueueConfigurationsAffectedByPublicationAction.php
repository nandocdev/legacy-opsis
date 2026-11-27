<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Forms;

use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use Illuminate\Database\Eloquent\Collection;

final class FindQueueConfigurationsAffectedByPublicationAction
{
    /**
     * @return Collection<int, QueueConfiguration>
     */
    public function execute(FormVersion $version): Collection
    {
        return QueueConfiguration::with(['queue', 'formVersion'])
            ->whereHas('formVersion', fn ($query) => $query->where('form_id', $version->form_id))
            ->where('form_version_id', '!=', $version->id)
            ->get();
    }
}
