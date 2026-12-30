<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetAudit;
use App\Modules\InventoryModule\DTOs\RegisterAssetAuditFindingDTO;
use App\Modules\InventoryModule\Enums\AssetAuditItemResult;
use App\Modules\InventoryModule\Events\AssetAuditFindingRegistered;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetAuditItem;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use Illuminate\Support\Facades\DB;

class RegisterAssetAuditFindingAction
{
    use GuardsAssetAudit;

    public function execute(RegisterAssetAuditFindingDTO $dto): AssetAuditItem
    {
        $item = DB::transaction(function () use ($dto): AssetAuditItem {
            $audit = $this->lockAudit($dto->auditId);

            if (! $audit->status->allowsFieldwork()) {
                throw AssetDomainException::auditVerificationClosed($audit->audit_number);
            }

            if (! $this->userExists($dto->registeredBy)) {
                throw AssetDomainException::userNotFound($dto->registeredBy);
            }

            if ($dto->observedCode === null && $dto->observedSerialNumber === null && $dto->observedDescription === null) {
                throw new AssetDomainException('El hallazgo debe incluir al menos un dato de identificación.');
            }

            $this->validateDocuments($dto->documentFileIds);
            $this->validateObservedReferences($dto);

            if ($dto->observedCode !== null && AssetAuditItem::query()
                ->forAudit($audit->id)
                ->where('observed_code', $dto->observedCode)
                ->exists()) {
                throw AssetDomainException::auditFindingDuplicate();
            }

            if ($dto->observedSerialNumber !== null && AssetAuditItem::query()
                ->forAudit($audit->id)
                ->where('observed_serial_number', $dto->observedSerialNumber)
                ->exists()) {
                throw AssetDomainException::auditFindingDuplicate();
            }

            return AssetAuditItem::query()->create([
                'audit_id' => $audit->id,
                'asset_id' => null,
                'finding_type' => $dto->findingType->value,
                'observed_code' => $dto->observedCode,
                'observed_serial_number' => $dto->observedSerialNumber,
                'observed_description' => $dto->observedDescription,
                'observed_location_id' => $dto->observedLocationId,
                'observed_custodian_employee_id' => $dto->observedCustodianEmployeeId,
                'observed_custodian_unit_id' => $dto->observedCustodianUnitId,
                'observed_condition' => $dto->observedCondition?->value,
                'result' => AssetAuditItemResult::Unregistered->value,
                'observations' => $dto->observations,
                'verified_by' => $dto->registeredBy,
                'verified_at' => now(),
                'document_file_ids' => $dto->documentFileIds,
                'resolution_status' => 'open',
            ]);
        });

        event(new AssetAuditFindingRegistered(
            auditId: (int) $item->audit_id,
            itemId: (int) $item->id,
            findingType: $item->finding_type->value,
            performedBy: $dto->registeredBy,
        ));

        return $item;
    }

    private function validateObservedReferences(RegisterAssetAuditFindingDTO $dto): void
    {
        if ($dto->observedLocationId !== null && ! DB::table('asset_locations')->where('id', $dto->observedLocationId)->exists()) {
            throw AssetDomainException::locationNotFound($dto->observedLocationId);
        }

        $valid = ($dto->observedCustodianEmployeeId !== null && $dto->observedCustodianUnitId === null)
            || ($dto->observedCustodianUnitId !== null && $dto->observedCustodianEmployeeId === null)
            || ($dto->observedCustodianEmployeeId === null && $dto->observedCustodianUnitId === null);

        if (! $valid) {
            throw AssetDomainException::invalidCustodian();
        }

        if ($dto->observedCustodianEmployeeId !== null) {
            $exists = DB::table('employees')
                ->where('id', $dto->observedCustodianEmployeeId)
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->exists();
            if (! $exists) {
                throw AssetDomainException::employeeNotFound($dto->observedCustodianEmployeeId);
            }
        }

        if ($dto->observedCustodianUnitId !== null && app(OrganizationalStructureQueryInterface::class)->getUnit($dto->observedCustodianUnitId) === null) {
            throw AssetDomainException::unitNotFound($dto->observedCustodianUnitId);
        }
    }
}
