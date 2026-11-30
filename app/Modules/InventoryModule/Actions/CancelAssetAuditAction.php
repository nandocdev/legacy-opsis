<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetAudit;
use App\Modules\InventoryModule\DTOs\CancelAssetAuditDTO;
use App\Modules\InventoryModule\Enums\AssetAuditStatus;
use App\Modules\InventoryModule\Events\AssetAuditCancelled;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetAudit;
use Illuminate\Support\Facades\DB;

class CancelAssetAuditAction
{
    use GuardsAssetAudit;

    public function execute(CancelAssetAuditDTO $dto): AssetAudit
    {
        if ($dto->cancellationReason === '') {
            throw new AssetDomainException('Cancelar una auditoría exige registrar el motivo.');
        }

        $audit = DB::transaction(function () use ($dto): AssetAudit {
            $audit = $this->lockAudit($dto->auditId);

            $this->assertAuditTransition($audit, [
                AssetAuditStatus::Draft,
                AssetAuditStatus::Planned,
                AssetAuditStatus::InProgress,
                AssetAuditStatus::UnderReview,
            ], 'cancelar');

            if (! $this->userExists($dto->cancelledBy)) {
                throw AssetDomainException::userNotFound($dto->cancelledBy);
            }

            $audit->fill([
                'status' => AssetAuditStatus::Cancelled->value,
                'cancelled_at' => now(),
                'cancelled_by' => $dto->cancelledBy,
                'cancellation_reason' => $dto->cancellationReason,
            ]);
            $audit->save();

            return $audit->refresh();
        });

        event(new AssetAuditCancelled(
            auditId: (int) $audit->id,
            auditNumber: (string) $audit->audit_number,
            performedBy: $dto->cancelledBy,
        ));

        return $audit;
    }
}
