<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetAudit;
use App\Modules\InventoryModule\DTOs\ScheduleAssetAuditDTO;
use App\Modules\InventoryModule\Enums\AssetAuditStatus;
use App\Modules\InventoryModule\Events\AssetAuditScheduled;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetAudit;
use Illuminate\Support\Facades\DB;

class ScheduleAssetAuditAction
{
    use GuardsAssetAudit;

    public function execute(ScheduleAssetAuditDTO $dto): AssetAudit
    {
        $audit = DB::transaction(function () use ($dto): AssetAudit {
            $audit = $this->lockAudit($dto->auditId);

            $this->assertAuditTransition($audit, [AssetAuditStatus::Draft, AssetAuditStatus::Planned], 'programar');

            if (! $this->userExists($dto->scheduledBy)) {
                throw AssetDomainException::userNotFound($dto->scheduledBy);
            }

            $audit->fill([
                'status' => AssetAuditStatus::Planned->value,
                'scheduled_at' => $dto->scheduledAt,
            ]);
            $audit->save();

            return $audit->refresh();
        });

        event(new AssetAuditScheduled(
            auditId: (int) $audit->id,
            auditNumber: (string) $audit->audit_number,
            performedBy: $dto->scheduledBy,
        ));

        return $audit;
    }
}
