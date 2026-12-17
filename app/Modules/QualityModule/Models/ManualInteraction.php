<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\User;
use App\Modules\FilesystemModule\Models\File;
use App\Modules\PersonnelModule\Models\Employee;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManualInteraction extends BaseModel
{
    protected $table = 'quality_manual_interactions';

    protected $fillable = [
        'file_id',
        'source_file_path',
        'source_time_range',
        'clip_duration_seconds',
        'clip_checksum',
        'agent_employee_id',
        'queue_id',
        'call_started_at',
        'call_duration_seconds',
        'extracted_by_user_id',
        'extracted_at',
        'notes',
        'data_classification',
        'retention_until',
        'consent_reference',
    ];

    protected function casts(): array
    {
        return [
            'call_started_at' => 'datetime',
            'extracted_at' => 'datetime',
            'retention_until' => 'date',
            'clip_duration_seconds' => 'integer',
            'call_duration_seconds' => 'integer',
        ];
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class, 'file_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'agent_employee_id');
    }

    public function queue(): BelongsTo
    {
        return $this->belongsTo(CallQueue::class, 'queue_id');
    }

    public function extractedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'extracted_by_user_id');
    }
}
