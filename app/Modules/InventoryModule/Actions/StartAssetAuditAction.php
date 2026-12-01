<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetAudit;
use App\Modules\InventoryModule\DTOs\StartAssetAuditDTO;
use App\Modules\InventoryModule\Enums\AssetAuditScope;
use App\Modules\InventoryModule\Enums\AssetAuditStatus;
use App\Modules\InventoryModule\Events\AssetAuditStarted;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetAudit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class StartAssetAuditAction
{
    use GuardsAssetAudit;

    public function execute(StartAssetAuditDTO $dto): AssetAudit
    {
        $audit = DB::transaction(function () use ($dto): AssetAudit {
            $audit = $this->lockAudit($dto->auditId);

            $this->assertAuditTransition($audit, [AssetAuditStatus::Draft, AssetAuditStatus::Planned], 'iniciar');

            if (! $this->userExists($dto->startedBy)) {
                throw AssetDomainException::userNotFound($dto->startedBy);
            }

            $count = 0;
            $this->scopeQuery($audit)->orderBy('id')->chunk(500, function ($assets) use ($audit, &$count): void {
                foreach ($assets as $asset) {
                    $audit->items()->create([
                        'asset_id' => $asset->id,
                        'expected_code' => $asset->code,
                        'expected_asset_number' => $asset->asset_number,
                        'expected_serial_number' => $asset->serial_number,
                        'expected_description' => $asset->description,
                        'expected_unit_id' => $asset->organizational_unit_id,
                        'expected_location_id' => $asset->location_id,
                        'expected_custodian_employee_id' => $asset->custodian_employee_id,
                        'expected_custodian_unit_id' => $asset->custodian_unit_id,
                        'expected_status' => $asset->status,
                        'expected_condition' => $asset->condition,
                        'result' => 'pending',
                        'resolution_status' => 'open',
                    ]);
                    $count++;
                }
            });

            if ($count === 0) {
                throw AssetDomainException::auditSnapshotEmpty($audit->audit_number);
            }

            $audit->fill([
                'status' => AssetAuditStatus::InProgress->value,
                'started_at' => now(),
                'started_by' => $dto->startedBy,
            ]);
            $audit->save();

            return $audit->refresh();
        });

        event(new AssetAuditStarted(
            auditId: (int) $audit->id,
            auditNumber: (string) $audit->audit_number,
            expectedItems: (int) $audit->items()->count(),
            performedBy: $dto->startedBy,
        ));

        return $audit;
    }

    private function scopeQuery(AssetAudit $audit): Builder
    {
        $query = Asset::query()->whereNull('deleted_at')->where('status', '!=', 'retired');

        if ($audit->scope_type === AssetAuditScope::Unit) {
            $query->where('organizational_unit_id', $audit->scope_unit_id);
        }

        if ($audit->scope_type === AssetAuditScope::Location) {
            $query->where('location_id', $audit->scope_location_id);
        }

        if ($audit->scope_type === AssetAuditScope::Selection) {
            $query->whereIn('id', $audit->scope_asset_ids ?? []);
        }

        return $query;
    }
}
