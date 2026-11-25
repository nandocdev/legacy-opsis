<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Enums\CommitmentStatus;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CoachingCommitment extends BaseModel
{
    protected $table = 'quality_coaching_commitments';

    protected $fillable = [
        'coaching_session_id',
        'improvement_plan_id',
        'description',
        'employee_id',
        'owner_id',
        'due_date',
        'status',
        'completed_at',
        'completion_evidence',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => CommitmentStatus::class,
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CoachingSession::class, 'coaching_session_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(ImprovementPlan::class, 'improvement_plan_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function progressEntries(): HasMany
    {
        return $this->hasMany(CommitmentProgressEntry::class, 'coaching_commitment_id')->latest();
    }

    public function isOverdue(): bool
    {
        return $this->status->isOpen()
            && $this->due_date !== null
            && $this->due_date->isPast()
            && ! $this->due_date->isToday();
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereIn('status', [
            CommitmentStatus::Pending->value,
            CommitmentStatus::InProgress->value,
        ])->whereDate('due_date', '<', now()->toDateString());
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [
            CommitmentStatus::Pending->value,
            CommitmentStatus::InProgress->value,
        ]);
    }
}
