<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetDisposal;
use App\Modules\InventoryModule\DTOs\ExecuteAssetDisposalDTO;
use App\Modules\InventoryModule\Enums\AssetAuditResolutionStatus;
use App\Modules\InventoryModule\Enums\AssetDisposalMethod;
use App\Modules\InventoryModule\Enums\AssetDisposalReason;
use App\Modules\InventoryModule\Enums\AssetDisposalStatus;
use App\Modules\InventoryModule\Enums\AssetMovementType;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Events\AssetDisposalExecuted;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetAssignment;
use App\Modules\InventoryModule\Models\AssetAuditItem;
use App\Modules\InventoryModule\Models\AssetDisposal;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use App\Modules\InventoryModule\Models\AssetTransfer;
use Illuminate\Support\Facades\DB;

class ExecuteAssetDisposalAction
{
    use GuardsAssetDisposal;

    public function execute(ExecuteAssetDisposalDTO $dto): AssetDisposal
    {
        $disposal = DB::transaction(function () use ($dto): AssetDisposal {
            $disposal = $this->lockDisposal($dto->disposalId);

            $this->assertTransition($disposal, [AssetDisposalStatus::Approved], 'ejecutar');

            if (! $this->userExists($dto->executedBy)) {
                throw AssetDomainException::userNotFound($dto->executedBy);
            }

            $asset = $this->lockAsset((int) $disposal->asset_id);

            if ($asset->status === AssetStatus::Retired) {
                throw AssetDomainException::disposalNotEligible($asset->code, 'el activo ya está retirado');
            }

            if (AssetTransfer::query()->forAsset($asset->id)->open()->exists()) {
                throw AssetDomainException::openTransferExists($asset->code);
            }

            if (AssetMaintenance::query()->forAsset($asset->id)->open()->exists()) {
                throw AssetDomainException::activeMaintenanceExists($asset->code);
            }

            $this->assertEvidence($disposal);

            $current = AssetAssignment::query()->forAsset($asset->id)->active()->lockForUpdate()->first();
            if ($current !== null) {
                $current->fill([
                    'ended_at' => now(),
                    'ended_by' => $dto->executedBy,
                    'end_reason' => "Baja patrimonial {$disposal->disposal_number}",
                ]);
                $current->save();
            }

            $previousStatus = $asset->status->value;
            $previousCondition = $asset->condition->value;

            $asset->fill([
                'custodian_type' => null,
                'custodian_employee_id' => null,
                'custodian_unit_id' => null,
                'status' => AssetStatus::Retired->value,
            ]);
            $asset->save();

            $asset->movements()->create([
                'movement_type' => AssetMovementType::Disposed->value,
                'occurred_at' => now(),
                'performed_by' => $dto->executedBy,
                'source_unit_id' => $asset->organizational_unit_id,
                'destination_unit_id' => $asset->organizational_unit_id,
                'source_location_id' => $asset->location_id,
                'destination_location_id' => $asset->location_id,
                'previous_status' => $previousStatus,
                'new_status' => AssetStatus::Retired->value,
                'previous_condition' => $previousCondition,
                'new_condition' => $previousCondition,
                'reference_type' => 'disposal',
                'reference_id' => $disposal->id,
                'description' => "Baja patrimonial {$disposal->disposal_number} de {$asset->code} ({$disposal->reason->value})",
                'metadata' => $this->documentMetadata($disposal),
            ]);

            $disposal->fill([
                'status' => AssetDisposalStatus::Executed->value,
                'executed_by' => $dto->executedBy,
                'executed_at' => now(),
                'effective_at' => now(),
            ]);
            $disposal->save();

            $this->resolveLinkedAuditFinding($disposal, $dto->executedBy);

            return $disposal->refresh();
        });

        event(new AssetDisposalExecuted(
            disposalId: (int) $disposal->id,
            disposalNumber: (string) $disposal->disposal_number,
            assetId: (int) $disposal->asset_id,
            performedBy: $dto->executedBy,
        ));

        return $disposal;
    }

    private function assertEvidence(AssetDisposal $disposal): void
    {
        $needsEvidence = $disposal->method !== AssetDisposalMethod::NotApplicable
            || in_array($disposal->reason, [
                AssetDisposalReason::Stolen,
                AssetDisposalReason::Lost,
                AssetDisposalReason::Destroyed,
            ], true);

        if ($needsEvidence && ($disposal->document_file_ids === null || $disposal->document_file_ids === [])) {
            throw AssetDomainException::disposalEvidenceRequired();
        }
    }

    /** @return array<string, mixed> */
    private function documentMetadata(AssetDisposal $disposal): array
    {
        $metadata = [
            'disposal_number' => $disposal->disposal_number,
            'reason' => $disposal->reason->value,
            'method' => $disposal->method->value,
        ];

        if ($disposal->document_file_ids !== null) {
            $metadata['documents'] = $disposal->document_file_ids;
        }

        return $metadata;
    }

    private function resolveLinkedAuditFinding(AssetDisposal $disposal, int $executor): void
    {
        if ($disposal->source_finding_id === null) {
            return;
        }

        $finding = AssetAuditItem::query()
            ->whereKey($disposal->source_finding_id)
            ->lockForUpdate()
            ->first();

        if ($finding === null || $finding->resolution_status !== AssetAuditResolutionStatus::Open) {
            return;
        }

        $finding->fill([
            'resolution_status' => AssetAuditResolutionStatus::Resolved->value,
            'corrective_action' => "Baja patrimonial {$disposal->disposal_number}",
            'corrective_reference_type' => 'disposal',
            'corrective_reference_id' => $disposal->id,
            'resolved_by' => $executor,
            'resolved_at' => now(),
            'resolution_notes' => 'Conciliación automática al ejecutar la disposición vinculada.',
        ]);
        $finding->save();
    }
}
