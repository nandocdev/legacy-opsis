<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\User;
use App\Modules\FilesystemModule\Models\File;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Enums\InteractionSourceType;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Interaction extends BaseModel
{
    protected $table = 'quality_interactions';

    protected $fillable = [
        'source_type',
        'call_record_id',
        'manual_interaction_id',
        'agent_employee_id',
        'queue_id',
        'call_started_at',
        'call_duration_seconds',
        'file_id',
        'clip_duration_seconds',
        'clip_checksum',
        'metadata_source',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'source_type' => InteractionSourceType::class,
            'call_started_at' => 'datetime',
            'call_duration_seconds' => 'integer',
            'clip_duration_seconds' => 'integer',
        ];
    }

    public function callRecord(): BelongsTo
    {
        return $this->belongsTo(CallRecord::class, 'call_record_id');
    }

    public function manualInteraction(): BelongsTo
    {
        return $this->belongsTo(ManualInteraction::class, 'manual_interaction_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'agent_employee_id');
    }

    public function queue(): BelongsTo
    {
        return $this->belongsTo(CallQueue::class, 'queue_id');
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class, 'file_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'interaction_id');
    }
}
