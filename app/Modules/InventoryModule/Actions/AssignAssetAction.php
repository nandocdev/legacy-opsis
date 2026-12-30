<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\DTOs\AssignAssetDTO;
use App\Modules\InventoryModule\Enums\AssetCustodianType;
use App\Modules\InventoryModule\Enums\AssetMovementType;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Events\AssetAssigned;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetAssignment;
use App\Shared\Contracts\Identity\UserLookupInterface;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use Illuminate\Support\Facades\DB;

class AssignAssetAction
{
    public function execute(AssignAssetDTO $dto): AssetAssignment
    {
        $assignment = DB::transaction(function () use ($dto): AssetAssignment {
            $asset = Asset::query()->whereKey($dto->assetId)->lockForUpdate()->firstOrFail();

            if ($asset->status !== AssetStatus::Available) {
                throw AssetDomainException::assetNotAssignable($asset->code, $asset->status->value);
            }

            if (AssetAssignment::query()->forAsset($asset->id)->active()->exists()) {
                throw AssetDomainException::activeAssignmentExists($asset->code);
            }

            $this->validateCustodian($dto);
            $this->validateReferences($dto);

            $previousUnitId = $asset->organizational_unit_id;
            $previousLocationId = $asset->location_id;

            $assignment = AssetAssignment::query()->create([
                'asset_id' => $asset->id,
                'custodian_employee_id' => $dto->custodianEmployeeId,
                'custodian_unit_id' => $dto->custodianUnitId,
                'organizational_unit_id' => $dto->organizationalUnitId,
                'location_id' => $dto->locationId,
                'assigned_at' => now(),
                'assigned_by' => $dto->assignedBy,
                'received_by' => $dto->receivedBy,
                'condition_at_assignment' => $asset->condition->value,
                'observations' => $dto->observations,
            ]);

            $asset->fill([
                'custodian_type' => $dto->custodianType->value,
                'custodian_employee_id' => $dto->custodianEmployeeId,
                'custodian_unit_id' => $dto->custodianUnitId,
                'organizational_unit_id' => $dto->organizationalUnitId,
                'location_id' => $dto->locationId,
                'status' => AssetStatus::Assigned->value,
            ]);
            $asset->save();

            $asset->movements()->create([
                'movement_type' => AssetMovementType::Assigned->value,
                'occurred_at' => now(),
                'performed_by' => $dto->assignedBy,
                'source_unit_id' => $previousUnitId,
                'destination_unit_id' => $dto->organizationalUnitId,
                'source_location_id' => $previousLocationId,
                'destination_location_id' => $dto->locationId,
                'previous_status' => AssetStatus::Available->value,
                'new_status' => AssetStatus::Assigned->value,
                'previous_condition' => $asset->condition->value,
                'new_condition' => $asset->condition->value,
                'reference_type' => 'assignment',
                'reference_id' => $assignment->id,
                'description' => "Asignación de {$asset->code}",
            ]);

            return $assignment;
        });

        event(new AssetAssigned(
            assetId: (int) $assignment->asset_id,
            assignmentId: (int) $assignment->id,
            custodianType: $dto->custodianType->value,
            custodianEmployeeId: $dto->custodianEmployeeId,
            custodianUnitId: $dto->custodianUnitId,
            organizationalUnitId: $dto->organizationalUnitId,
            locationId: $dto->locationId,
            performedBy: $dto->assignedBy,
        ));

        return $assignment;
    }

    private function validateCustodian(AssignAssetDTO $dto): void
    {
        $valid = ($dto->custodianType === AssetCustodianType::Employee && $dto->custodianEmployeeId !== null && $dto->custodianUnitId === null)
            || ($dto->custodianType === AssetCustodianType::OrganizationalUnit && $dto->custodianUnitId !== null && $dto->custodianEmployeeId === null);

        if (! $valid) {
            throw AssetDomainException::invalidCustodian();
        }

        if ($dto->custodianType === AssetCustodianType::Employee) {
            $exists = DB::table('employees')
                ->where('id', $dto->custodianEmployeeId)
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->exists();
            if (! $exists) {
                throw AssetDomainException::employeeNotFound((int) $dto->custodianEmployeeId);
            }
        }

        if ($dto->custodianType === AssetCustodianType::OrganizationalUnit) {
            $exists = app(OrganizationalStructureQueryInterface::class)->getUnit((int) $dto->custodianUnitId) !== null;
            if (! $exists) {
                throw AssetDomainException::unitNotFound((int) $dto->custodianUnitId);
            }
        }
    }

    private function validateReferences(AssignAssetDTO $dto): void
    {
        $unitExists = app(OrganizationalStructureQueryInterface::class)->getUnit($dto->organizationalUnitId) !== null;
        if (! $unitExists) {
            throw AssetDomainException::unitNotFound($dto->organizationalUnitId);
        }

        $locationExists = DB::table('asset_locations')->where('id', $dto->locationId)->where('is_active', true)->exists();
        if (! $locationExists) {
            throw AssetDomainException::locationNotFound($dto->locationId);
        }

        if (! app(UserLookupInterface::class)->exists($dto->assignedBy)) {
            throw AssetDomainException::userNotFound($dto->assignedBy);
        }

        if ($dto->receivedBy !== null && ! app(UserLookupInterface::class)->exists($dto->receivedBy)) {
            throw AssetDomainException::userNotFound($dto->receivedBy);
        }
    }
}
