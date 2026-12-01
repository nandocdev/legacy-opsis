<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetAudit;
use App\Modules\InventoryModule\DTOs\CompleteAssetAuditDTO;
use App\Modules\InventoryModule\Enums\AssetAuditItemResult;
use App\Modules\InventoryModule\Enums\AssetAuditStatus;
use App\Modules\InventoryModule\Events\AssetAuditSubmittedForReview;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetAudit;
use Illuminate\Support\Facades\DB;

class CompleteAssetAuditAction
{
    use GuardsAssetAudit;

    public function execute(CompleteAssetAuditDTO $dto): AssetAudit
    {
        $audit = DB::transaction(function () use ($dto): AssetAudit {
            $audit = $this->lockAudit($dto->auditId);

            $this->assertAuditTransition($audit, [AssetAuditStatus::InProgress], 'completar levantamiento');

            if (! $this->userExists($dto->completedBy)) {
                throw AssetDomainException::userNotFound($dto->completedBy);
            }

            $pending = $audit->items()->where('result', AssetAuditItemResult::Pending->value)->exists();
            if ($pending) {
                throw AssetDomainException::auditHasPendingItems($audit->audit_number);
            }

            $audit->fill([
                'status' => AssetAuditStatus::UnderReview->value,
                'completed_at' => now(),
                'reviewed_by' => $dto->completedBy,
            ]);
            $audit->save();

            return $audit->refresh();
        });

        event(new AssetAuditSubmittedForReview(
            auditId: (int) $audit->id,
            auditNumber: (string) $audit->audit_number,
            performedBy: $dto->completedBy,
        ));

        return $audit;
    }
}
