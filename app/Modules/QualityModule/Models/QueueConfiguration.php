<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\QualityModule\Enums\SamplingMode;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QueueConfiguration extends BaseModel
{
    protected $table = 'quality_queue_configurations';

    protected $fillable = [
        'queue_id',
        'form_version_id',
        'sampling_strategy',
        'sampling_mode',
        'is_active',
        'valid_from',
        'valid_to',
    ];

    protected function casts(): array
    {
        return [
            'sampling_strategy' => SamplingStrategy::class,
            'sampling_mode' => SamplingMode::class,
            'is_active' => 'boolean',
            'valid_from' => 'date',
            'valid_to' => 'date',
        ];
    }

    public function queue(): BelongsTo
    {
        return $this->belongsTo(CallQueue::class, 'queue_id');
    }

    public function formVersion(): BelongsTo
    {
        return $this->belongsTo(FormVersion::class, 'form_version_id');
    }

    public function isCurrentlyActive(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $today = now()->toDateString();

        if ($this->valid_from !== null && $this->valid_from->toDateString() > $today) {
            return false;
        }

        return $this->valid_to === null || $this->valid_to->toDateString() >= $today;
    }
}
