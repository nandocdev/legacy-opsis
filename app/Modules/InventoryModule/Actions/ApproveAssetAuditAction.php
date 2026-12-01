<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetAudit;
use App\Modules\InventoryModule\DTOs\ApproveAssetAuditDTO;
use App\Modules\InventoryModule\Enums\AssetAuditStatus;
use App\Modules\InventoryModule\Events\AssetAuditApproved;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetAudit;
use Illuminate\Support\Facades\DB;

class ApproveAssetAuditAction
{
    use GuardsAssetAudit;

    public function execute(ApproveAssetAuditDTO $dto): AssetAudit
    {
        $audit = DB::transaction(function () use ($dto): AssetAudit {
            $audit = $this->lockAudit($dto->auditId);

            $this->assertAuditTransition($audit, [AssetAuditStatus::UnderReview], 'aprobar');

            if (! $this->userExists($dto->approvedBy)) {
                throw AssetDomainException::userNotFound($dto->approvedBy);
            }

            $audit->fill([
                'status' => AssetAuditStatus::Approved->value,
                'approved_at' => now(),
                'approved_by' => $dto->approvedBy,
                'approval_comments' => $dto->approvalComments,
            ]);
            $audit->save();

            return $audit->refresh();
        });

        event(new AssetAuditApproved(
            auditId: (int) $audit->id,
            auditNumber: (string) $audit->audit_number,
            performedBy: $dto->approvedBy,
        ));

        return $audit;
    }
}
