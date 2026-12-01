<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions\Concerns;

use App\Modules\InventoryModule\Enums\AssetAuditStatus;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetAudit;
use Illuminate\Support\Facades\DB;

trait GuardsAssetAudit
{
    protected function lockAudit(int $auditId): AssetAudit
    {
        return AssetAudit::query()->whereKey($auditId)->lockForUpdate()->firstOrFail();
    }

    /**
     * @param  array<AssetAuditStatus>  $allowed
     */
    protected function assertAuditTransition(AssetAudit $audit, array $allowed, string $action): void
    {
        if (! in_array($audit->status, $allowed, true)) {
            throw AssetDomainException::invalidAuditTransition(
                $audit->audit_number,
                $audit->status->value,
                $action
            );
        }
    }

    protected function userExists(int $userId): bool
    {
        return DB::table('users')->where('id', $userId)->exists();
    }

    /** @param array<int>|null $fileIds */
    protected function validateDocuments(?array $fileIds): void
    {
        if ($fileIds === null) {
            return;
        }

        foreach ($fileIds as $fileId) {
            if (! DB::table('files')->where('id', $fileId)->exists()) {
                throw AssetDomainException::documentNotFound($fileId);
            }
        }
    }

    protected function validateCorrectiveReference(?string $type, ?int $id): void
    {
        if ($type === null) {
            return;
        }

        if (! in_array($type, ['transfer', 'maintenance', 'assignment', 'disposal', 'other'], true)) {
            throw new AssetDomainException("Tipo de referencia correctiva inválido: {$type}.");
        }

        if ($id === null) {
            return;
        }

        $table = match ($type) {
            'transfer' => 'asset_transfers',
            'maintenance' => 'asset_maintenances',
            'assignment' => 'asset_assignments',
            'disposal' => 'asset_disposals',
            default => null,
        };

        if ($table !== null && ! DB::table($table)->where('id', $id)->exists()) {
            throw AssetDomainException::auditCorrectiveReferenceInvalid($type, $id);
        }
    }
}
