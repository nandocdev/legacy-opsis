<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetAudit;
use App\Modules\InventoryModule\DTOs\ResolveAssetAuditItemDTO;
use App\Modules\InventoryModule\Enums\AssetAuditItemResult;
use App\Modules\InventoryModule\Enums\AssetAuditResolutionStatus;
use App\Modules\InventoryModule\Events\AssetAuditFindingResolved;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetAuditItem;
use Illuminate\Support\Facades\DB;

class ResolveAssetAuditItemAction
{
    use GuardsAssetAudit;

    public function execute(ResolveAssetAuditItemDTO $dto): AssetAuditItem
    {
        $item = DB::transaction(function () use ($dto): AssetAuditItem {
            $item = AssetAuditItem::query()->whereKey($dto->itemId)->lockForUpdate()->firstOrFail();
            $audit = $this->lockAudit((int) $item->audit_id);

            if ($audit->status->isTerminal()) {
                throw AssetDomainException::auditVerificationClosed($audit->audit_number);
            }

            if (! $item->result->isDiscrepancy()) {
                throw AssetDomainException::auditResolutionNotRequired();
            }

            if ($item->resolution_status !== AssetAuditResolutionStatus::Open) {
                throw AssetDomainException::invalidAuditTransition(
                    $audit->audit_number,
                    $item->resolution_status->value,
                    'resolver'
                );
            }

            if ($dto->correctiveAction === '') {
                throw new AssetDomainException('La resolución exige registrar la acción correctiva.');
            }

            if ($dto->resolutionStatus === AssetAuditResolutionStatus::Resolved && $dto->correctiveReferenceType === null) {
                throw new AssetDomainException('Resolver una discrepancia exige vincular la operación correctiva.');
            }

            $this->validateCorrectiveReference($dto->correctiveReferenceType, $dto->correctiveReferenceId);

            if (! $this->userExists($dto->resolvedBy)) {
                throw AssetDomainException::userNotFound($dto->resolvedBy);
            }

            if (! in_array($item->result, [AssetAuditItemResult::Unregistered, AssetAuditItemResult::NotFound], true)
                && $dto->resolutionStatus === AssetAuditResolutionStatus::Dismissed
                && $dto->resolutionNotes === null) {
                throw new AssetDomainException('Desestimar una discrepancia exige registrar la justificación.');
            }

            $item->fill([
                'resolution_status' => $dto->resolutionStatus->value,
                'corrective_action' => $dto->correctiveAction,
                'corrective_reference_type' => $dto->correctiveReferenceType,
                'corrective_reference_id' => $dto->correctiveReferenceId,
                'resolved_by' => $dto->resolvedBy,
                'resolved_at' => now(),
                'resolution_notes' => $dto->resolutionNotes,
            ]);
            $item->save();

            return $item->refresh();
        });

        event(new AssetAuditFindingResolved(
            auditId: (int) $item->audit_id,
            itemId: (int) $item->id,
            resolutionStatus: $item->resolution_status->value,
            performedBy: $dto->resolvedBy,
        ));

        return $item;
    }
}
