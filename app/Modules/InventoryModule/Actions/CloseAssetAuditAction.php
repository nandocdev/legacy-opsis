<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetAudit;
use App\Modules\InventoryModule\DTOs\CloseAssetAuditDTO;
use App\Modules\InventoryModule\Enums\AssetAuditItemResult;
use App\Modules\InventoryModule\Enums\AssetAuditResolutionStatus;
use App\Modules\InventoryModule\Enums\AssetAuditStatus;
use App\Modules\InventoryModule\Events\AssetAuditClosed;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetAudit;
use Illuminate\Support\Facades\DB;

class CloseAssetAuditAction
{
    use GuardsAssetAudit;

    public function execute(CloseAssetAuditDTO $dto): AssetAudit
    {
        $audit = DB::transaction(function () use ($dto): AssetAudit {
            $audit = $this->lockAudit($dto->auditId);

            $this->assertAuditTransition($audit, [AssetAuditStatus::Approved], 'cerrar');

            if (! $this->userExists($dto->closedBy)) {
                throw AssetDomainException::userNotFound($dto->closedBy);
            }

            if ($audit->items()->where('result', AssetAuditItemResult::Pending->value)->exists()) {
                throw AssetDomainException::auditHasPendingItems($audit->audit_number);
            }

            $openResolutions = $audit->items()
                ->whereNotIn('result', [AssetAuditItemResult::Verified->value])
                ->where('resolution_status', AssetAuditResolutionStatus::Open->value)
                ->exists();

            if ($openResolutions) {
                throw AssetDomainException::auditHasOpenResolutions($audit->audit_number);
            }

            $audit->fill([
                'status' => AssetAuditStatus::Closed->value,
                'closed_at' => now(),
                'closed_by' => $dto->closedBy,
            ]);
            $audit->save();

            return $audit->refresh();
        });

        event(new AssetAuditClosed(
            auditId: (int) $audit->id,
            auditNumber: (string) $audit->audit_number,
            performedBy: $dto->closedBy,
        ));

        return $audit;
    }
}
