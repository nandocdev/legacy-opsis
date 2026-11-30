<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetAudit;
use App\Modules\InventoryModule\DTOs\RejectAssetAuditDTO;
use App\Modules\InventoryModule\Enums\AssetAuditStatus;
use App\Modules\InventoryModule\Events\AssetAuditRejected;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetAudit;
use Illuminate\Support\Facades\DB;

class RejectAssetAuditAction
{
    use GuardsAssetAudit;

    public function execute(RejectAssetAuditDTO $dto): AssetAudit
    {
        if ($dto->rejectionReason === '') {
            throw AssetDomainException::auditRejectionReasonRequired();
        }

        $audit = DB::transaction(function () use ($dto): AssetAudit {
            $audit = $this->lockAudit($dto->auditId);

            $this->assertAuditTransition($audit, [AssetAuditStatus::UnderReview], 'rechazar');

            if (! $this->userExists($dto->rejectedBy)) {
                throw AssetDomainException::userNotFound($dto->rejectedBy);
            }

            $audit->fill([
                'status' => AssetAuditStatus::InProgress->value,
                'rejection_reason' => $dto->rejectionReason,
                'reviewed_by' => $dto->rejectedBy,
            ]);
            $audit->save();

            return $audit->refresh();
        });

        event(new AssetAuditRejected(
            auditId: (int) $audit->id,
            auditNumber: (string) $audit->audit_number,
            performedBy: $dto->rejectedBy,
        ));

        return $audit;
    }
}
