<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Models;

use App\Modules\InventoryModule\Enums\AssetLocationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetLocation extends Model
{
    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'location_type',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'location_type' => AssetLocationType::class,
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'location_id');
    }
}
