<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\ConnectModule\Models\Channel;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Form extends BaseModel
{
    protected $table = 'quality_forms';

    protected $fillable = [
        'code',
        'name',
        'description',
        'channel_id',
        'is_active',
        'legacy_source',
        'legacy_reference',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class, 'channel_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(FormVersion::class, 'form_id');
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(FormVersion::class, 'form_id')->latestOfMany('version');
    }

    public function publishedVersion(): HasOne
    {
        return $this->hasOne(FormVersion::class, 'form_id')
            ->where('status', 'published')
            ->latestOfMany('version');
    }

    public function queueConfigurations(): HasManyThrough
    {
        return $this->hasManyThrough(
            QueueConfiguration::class,
            FormVersion::class,
            'form_id',
            'form_version_id',
        );
    }
}
