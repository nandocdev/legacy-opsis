<?php

declare(strict_types=1);

namespace App\Modules\AnalyticsModule\Models;

use App\Shared\Models\BaseModel;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Trazabilidad de ejecuciones del pipeline analítico (Fase 4, addendum A1/A2).
 *
 * Sin unique total por (proceso, período): el historial se conserva.
 * Una sola fila 'running' por (proceso, período) vía índice parcial.
 */
class AnalyticsProcessingRun extends BaseModel
{
    protected $table = 'analytics_processing_runs';

    public const STATUS_PENDING = 'pending';

    public const STATUS_RUNNING = 'running';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_COMPLETED_WITH_WARNINGS = 'completed_with_warnings';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'process_type',
        'status',
        'period_from',
        'period_to',
        'started_at',
        'finished_at',
        'duration_ms',
        'records_read',
        'records_created',
        'records_updated',
        'records_skipped',
        'error_count',
        'error_summary',
        'parameters',
        'parent_run_id',
        'triggered_by',
        'rules_version',
    ];

    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'parameters' => 'array',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_run_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_run_id');
    }

    public static function start(string $processType, CarbonInterface $from, CarbonInterface $to, ?string $triggeredBy = null, array $parameters = []): self
    {
        return self::create([
            'process_type' => $processType,
            'status' => self::STATUS_RUNNING,
            'period_from' => $from->toDateString(),
            'period_to' => $to->toDateString(),
            'started_at' => now(),
            'triggered_by' => $triggeredBy,
            'parameters' => $parameters === [] ? null : $parameters,
        ]);
    }

    public function finish(array $stats = []): self
    {
        $this->fill($stats);
        $this->status = ((int) ($this->error_count ?? 0)) > 0 || ($stats['completed_with_warnings'] ?? false)
            ? self::STATUS_COMPLETED_WITH_WARNINGS
            : self::STATUS_COMPLETED;
        $this->finished_at = now();
        $this->duration_ms = $this->started_at ? (int) (now()->diffInMilliseconds($this->started_at)) : null;
        $this->save();

        return $this;
    }

    public function fail(string $errorSummary): self
    {
        $this->status = self::STATUS_FAILED;
        $this->error_summary = $errorSummary;
        $this->error_count = ((int) ($this->error_count ?? 0)) + 1;
        $this->finished_at = now();
        $this->duration_ms = $this->started_at ? (int) (now()->diffInMilliseconds($this->started_at)) : null;
        $this->save();

        return $this;
    }

    public function child(string $triggeredBy): self
    {
        return self::create([
            'process_type' => $this->process_type,
            'status' => self::STATUS_PENDING,
            'period_from' => $this->period_from,
            'period_to' => $this->period_to,
            'parent_run_id' => $this->id,
            'triggered_by' => $triggeredBy,
            'rules_version' => $this->rules_version,
        ]);
    }
}
