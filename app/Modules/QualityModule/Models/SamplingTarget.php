<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SamplingTarget extends BaseModel
{
    protected $table = 'quality_sampling_targets';

    protected $fillable = [
        'queue_id',
        'period_type',
        'period_start',
        'period_end',
        'target_per_agent',
        'target_total',
        'strategy',
        'exclusions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'target_per_agent' => 'integer',
            'target_total' => 'integer',
            'strategy' => SamplingStrategy::class,
            'exclusions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function queue(): BelongsTo
    {
        return $this->belongsTo(CallQueue::class, 'queue_id');
    }
}
