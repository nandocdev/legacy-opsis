<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetDisposal;
use App\Modules\InventoryModule\DTOs\CreateAssetDisposalDTO;
use App\Modules\InventoryModule\Enums\AssetDisposalStatus;
use App\Modules\InventoryModule\Events\AssetDisposalCreated;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetDisposal;
use Illuminate\Support\Facades\DB;

class CreateAssetDisposalAction
{
    use GuardsAssetDisposal;

    public function execute(CreateAssetDisposalDTO $dto): AssetDisposal
    {
        $disposal = DB::transaction(function () use ($dto): AssetDisposal {
            $asset = $this->lockAsset($dto->assetId);

            $this->assertEligibleForNewDisposal($asset);
            $this->validateMatrix($dto->reason, $dto->method);
            $this->validateJustification($dto->reason, $dto->justification);
            $this->validateDocuments($dto->documentFileIds);
            $this->validateSourceReferences($dto->sourceMaintenanceId, $dto->sourceFindingId);

            if (! $this->userExists($dto->requestedBy)) {
                throw AssetDomainException::userNotFound($dto->requestedBy);
            }

            return AssetDisposal::query()->create([
                'disposal_number' => $this->nextNumber(),
                'asset_id' => $asset->id,
                'status' => AssetDisposalStatus::Draft->value,
                'reason' => $dto->reason->value,
                'method' => $dto->method->value,
                'justification' => $dto->justification,
                'origin_code' => $asset->code,
                'origin_asset_number' => $asset->asset_number,
                'origin_serial_number' => $asset->serial_number,
                'origin_description' => $asset->description,
                'origin_category_id' => $asset->category_id,
                'origin_brand_id' => $asset->brand_id,
                'origin_status' => $asset->status->value,
                'origin_condition' => $asset->condition->value,
                'origin_unit_id' => $asset->organizational_unit_id,
                'origin_location_id' => $asset->location_id,
                'origin_custodian_employee_id' => $asset->custodian_employee_id,
                'origin_custodian_unit_id' => $asset->custodian_unit_id,
                'requested_by' => $dto->requestedBy,
                'requested_at' => now(),
                'source_maintenance_id' => $dto->sourceMaintenanceId,
                'source_finding_id' => $dto->sourceFindingId,
                'document_file_ids' => $dto->documentFileIds,
                'observations' => $dto->observations,
            ]);
        });

        event(new AssetDisposalCreated(
            disposalId: (int) $disposal->id,
            disposalNumber: (string) $disposal->disposal_number,
            assetId: (int) $disposal->asset_id,
            performedBy: $dto->requestedBy,
        ));

        return $disposal;
    }

    private function nextNumber(): string
    {
        $last = AssetDisposal::query()->where('disposal_number', 'like', 'DSP-%')->orderByDesc('id')->value('disposal_number');

        $next = 1;
        if (is_string($last) && preg_match('/DSP-(\d+)/', $last, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        return sprintf('DSP-%06d', $next);
    }
}
