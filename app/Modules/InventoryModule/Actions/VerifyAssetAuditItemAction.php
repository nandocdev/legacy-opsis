<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetAudit;
use App\Modules\InventoryModule\DTOs\VerifyAssetAuditItemDTO;
use App\Modules\InventoryModule\Enums\AssetAuditItemResult;
use App\Modules\InventoryModule\Events\AssetAuditItemVerified;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetAuditItem;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use Illuminate\Support\Facades\DB;

class VerifyAssetAuditItemAction
{
    use GuardsAssetAudit;

    public function execute(VerifyAssetAuditItemDTO $dto): AssetAuditItem
    {
        $item = DB::transaction(function () use ($dto): AssetAuditItem {
            $item = AssetAuditItem::query()->whereKey($dto->itemId)->lockForUpdate()->firstOrFail();
            $audit = $this->lockAudit((int) $item->audit_id);

            if (! $audit->status->allowsFieldwork()) {
                throw AssetDomainException::auditVerificationClosed($audit->audit_number);
            }

            if ($item->isFinding()) {
                throw new AssetDomainException('Los hallazgos se verifican mediante su registro, no como activos esperados.');
            }

            if (! $this->userExists($dto->verifiedBy)) {
                throw AssetDomainException::userNotFound($dto->verifiedBy);
            }

            $isCorrection = $item->result !== AssetAuditItemResult::Pending;
            if ($isCorrection && ($dto->correctionReason === null || $dto->correctionReason === '')) {
                throw AssetDomainException::auditCorrectionReasonRequired();
            }

            $this->validateDocuments($dto->documentFileIds);
            $this->validateObservedReferences($dto);

            if ($dto->notFound) {
                $result = AssetAuditItemResult::NotFound;
                $observed = $this->clearedObserved();
            } elseif ($dto->requiresReview) {
                $result = AssetAuditItemResult::RequiresReview;
                $observed = $this->observedPayload($dto);
            } else {
                [$result, $observed] = $this->compare($item, $dto);
            }

            $item->fill(array_merge($observed, [
                'result' => $result->value,
                'observations' => $dto->observations ?? $item->observations,
                'verified_by' => $dto->verifiedBy,
                'verified_at' => now(),
                'document_file_ids' => $dto->documentFileIds ?? $item->document_file_ids,
                'resolution_status' => 'open',
                'corrective_action' => null,
                'corrective_reference_type' => null,
                'corrective_reference_id' => null,
                'resolved_by' => null,
                'resolved_at' => null,
                'resolution_notes' => null,
            ]));

            if ($isCorrection) {
                $item->fill([
                    'corrected_by' => $dto->verifiedBy,
                    'corrected_at' => now(),
                    'correction_reason' => $dto->correctionReason,
                ]);
            }

            $item->save();

            return $item->refresh();
        });

        event(new AssetAuditItemVerified(
            auditId: (int) $item->audit_id,
            itemId: (int) $item->id,
            result: $item->result->value,
            performedBy: $dto->verifiedBy,
        ));

        return $item;
    }

    /**
     * @return array{AssetAuditItemResult, array<string, mixed>}
     */
    private function compare(AssetAuditItem $item, VerifyAssetAuditItemDTO $dto): array
    {
        $mismatches = [];
        $observed = $this->observedPayload($dto);

        if ($observed['observed_location_id'] !== (int) $item->expected_location_id) {
            $mismatches[] = AssetAuditItemResult::LocationMismatch;
        }

        $expectedEmployee = (int) $item->expected_custodian_employee_id;
        $expectedUnit = (int) $item->expected_custodian_unit_id;
        $observedEmployee = (int) ($observed['observed_custodian_employee_id'] ?? 0);
        $observedUnit = (int) ($observed['observed_custodian_unit_id'] ?? 0);
        if ($observedEmployee !== $expectedEmployee || $observedUnit !== $expectedUnit) {
            $mismatches[] = AssetAuditItemResult::CustodianMismatch;
        }

        if ($observed['observed_condition'] !== null && $observed['observed_condition'] !== $item->expected_condition) {
            $mismatches[] = AssetAuditItemResult::ConditionMismatch;
        }

        $codeChanged = $observed['observed_code'] !== null && $observed['observed_code'] !== $item->expected_code;
        $serialChanged = $observed['observed_serial_number'] !== null && $observed['observed_serial_number'] !== $item->expected_serial_number;
        if ($codeChanged || $serialChanged) {
            $mismatches[] = AssetAuditItemResult::IdentificationMismatch;
        }

        if ($mismatches === []) {
            return [AssetAuditItemResult::Verified, $observed];
        }

        if (count($mismatches) === 1) {
            return [$mismatches[0], $observed];
        }

        return [AssetAuditItemResult::MultipleMismatches, $observed];
    }

    /** @return array<string, mixed> */
    private function observedPayload(VerifyAssetAuditItemDTO $dto): array
    {
        return [
            'observed_code' => $dto->observedCode,
            'observed_serial_number' => $dto->observedSerialNumber,
            'observed_description' => $dto->observedDescription,
            'observed_location_id' => $dto->observedLocationId,
            'observed_custodian_employee_id' => $dto->observedCustodianEmployeeId,
            'observed_custodian_unit_id' => $dto->observedCustodianUnitId,
            'observed_condition' => $dto->observedCondition?->value,
        ];
    }

    /** @return array<string, mixed> */
    private function clearedObserved(): array
    {
        return [
            'observed_code' => null,
            'observed_serial_number' => null,
            'observed_description' => null,
            'observed_location_id' => null,
            'observed_custodian_employee_id' => null,
            'observed_custodian_unit_id' => null,
            'observed_condition' => null,
        ];
    }

    private function validateObservedReferences(VerifyAssetAuditItemDTO $dto): void
    {
        if ($dto->notFound) {
            return;
        }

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
