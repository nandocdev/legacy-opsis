<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class CalibrationResult extends BaseModel
{
    protected $table = 'quality_calibration_results';

    protected $fillable = [
        'calibration_session_id',
        'consensus_score',
        'consensus_justification',
        'summary',
        'facilitator_observations',
        'conclusions',
        'snapshot',
        'generated_by',
        'generated_at',
        'frozen_at',
    ];

    protected function casts(): array
    {
        return [
            'consensus_score' => 'integer',
            'snapshot' => 'array',
            'generated_at' => 'datetime',
            'frozen_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CalibrationSession::class, 'calibration_session_id');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function isFrozen(): bool
    {
        return $this->frozen_at !== null;
    }

    protected static function booted(): void
    {
        static::updating(function (self $result): void {
            if ($result->getOriginal('frozen_at') !== null) {
                throw new LogicException('El resultado congelado de una calibración cerrada es inmutable.');
            }
        });

        static::deleting(function (self $result): void {
            if ($result->getOriginal('frozen_at') !== null) {
                throw new LogicException('No se puede eliminar un resultado de calibración congelado.');
            }
        });
    }
}
