<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\ImprovementVerificationResult;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImprovementVerification extends BaseModel
{
    protected $table = 'quality_improvement_verifications';

    protected $fillable = [
        'improvement_plan_id',
        'evaluation_id',
        'verified_by',
        'verified_at',
        'result',
        'evidence',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'result' => ImprovementVerificationResult::class,
            'verified_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(ImprovementPlan::class, 'improvement_plan_id');
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class, 'evaluation_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
