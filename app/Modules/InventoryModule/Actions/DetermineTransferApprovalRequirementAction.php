<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Enums\AssetTransferType;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\Asset;

class DetermineTransferApprovalRequirementAction
{
    /**
     * @return array{transfer_type: AssetTransferType, requires_approval: bool}
     */
    public function execute(
        Asset $asset,
        int $destinationUnitId,
        string $destinationCustodianType,
        ?int $destinationCustodianEmployeeId,
        ?int $destinationCustodianUnitId,
        int $destinationLocationId,
    ): array {
        $unitChanged = $destinationUnitId !== (int) $asset->organizational_unit_id;
        $locationChanged = $destinationLocationId !== (int) $asset->location_id;
        $custodianChanged = $this->custodianChanged(
            $asset,
            $destinationCustodianType,
            $destinationCustodianEmployeeId,
            $destinationCustodianUnitId,
        );

        if (! $unitChanged && ! $locationChanged && ! $custodianChanged) {
            throw AssetDomainException::transferWithoutChanges($asset->code);
        }

        if ($unitChanged) {
            return ['transfer_type' => AssetTransferType::UnitChange, 'requires_approval' => true];
        }

        if ($custodianChanged) {
            // La transferencia de custodia es una acción directa con confirmación:
            // no pasa por aprobación, se ejecuta al confirmar.
            return ['transfer_type' => AssetTransferType::CustodianChange, 'requires_approval' => false];
        }

        return ['transfer_type' => AssetTransferType::LocationChange, 'requires_approval' => false];
    }

    private function custodianChanged(
        Asset $asset,
        string $destinationCustodianType,
        ?int $destinationCustodianEmployeeId,
        ?int $destinationCustodianUnitId,
    ): bool {
        $currentType = $asset->custodian_type?->value;

        if ($currentType !== $destinationCustodianType) {
            return true;
        }

        return (int) $asset->custodian_employee_id !== (int) $destinationCustodianEmployeeId
            || (int) $asset->custodian_unit_id !== (int) $destinationCustodianUnitId;
    }
}
