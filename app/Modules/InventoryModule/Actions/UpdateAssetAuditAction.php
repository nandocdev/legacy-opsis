<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetAudit;
use App\Modules\InventoryModule\DTOs\UpdateAssetAuditDTO;
use App\Modules\InventoryModule\Enums\AssetAuditStatus;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetAudit;
use Illuminate\Support\Facades\DB;

class UpdateAssetAuditAction
{
    use GuardsAssetAudit;

    public function execute(UpdateAssetAuditDTO $dto): AssetAudit
    {
        return DB::transaction(function () use ($dto): AssetAudit {
            $audit = $this->lockAudit($dto->auditId);

            $this->assertAuditTransition($audit, [AssetAuditStatus::Draft], 'actualizar');

            $payload = [];

            if ($dto->name !== null) {
                if (trim($dto->name) === '') {
                    throw new AssetDomainException('El nombre de la auditoría es obligatorio.');
                }
                $payload['name'] = trim($dto->name);
            }

            if ($dto->description !== null) {
                $payload['description'] = $dto->description;
            }

            if ($dto->scheduledAt !== null) {
                if (strtotime($dto->scheduledAt) < strtotime('today')) {
                    throw new AssetDomainException('La fecha programada no puede ser anterior a hoy.');
                }
                $payload['scheduled_at'] = $dto->scheduledAt;
            }

            if ($dto->responsibleUserId !== null) {
                if (! $this->userExists($dto->responsibleUserId)) {
                    throw AssetDomainException::userNotFound($dto->responsibleUserId);
                }
                $payload['responsible_user_id'] = $dto->responsibleUserId;
            }

            if ($dto->observations !== null) {
                $payload['observations'] = $dto->observations;
            }

            if ($payload !== []) {
                $audit->fill($payload);
                $audit->save();
            }

            return $audit->refresh();
        });
    }
}
