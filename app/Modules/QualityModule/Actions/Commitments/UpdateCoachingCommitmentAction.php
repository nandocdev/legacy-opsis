<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Commitments;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Models\CoachingCommitment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UpdateCoachingCommitmentAction
{
    /**
     * @param  array{description?: string, owner_id?: int, due_date?: string}  $data
     */
    public function execute(CoachingCommitment $commitment, array $data): CoachingCommitment
    {
        return DB::transaction(function () use ($commitment, $data) {
            $locked = CoachingCommitment::lockForUpdate()->findOrFail($commitment->id);

            if (! $locked->status->isOpen()) {
                throw new InvalidArgumentException('Solo se puede editar un compromiso abierto.');
            }

            $locked->update([
                'description' => $data['description'] ?? $locked->description,
                'owner_id' => $data['owner_id'] ?? $locked->owner_id,
                'due_date' => $data['due_date'] ?? $locked->due_date,
            ]);

            AuditLog::log($locked, 'updated');

            return $locked->refresh();
        });
    }
}
