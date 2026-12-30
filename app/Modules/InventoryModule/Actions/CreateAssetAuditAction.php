<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetAudit;
use App\Modules\InventoryModule\DTOs\CreateAssetAuditDTO;
use App\Modules\InventoryModule\Enums\AssetAuditScope;
use App\Modules\InventoryModule\Enums\AssetAuditStatus;
use App\Modules\InventoryModule\Events\AssetAuditCreated;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetAudit;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use Illuminate\Support\Facades\DB;

class CreateAssetAuditAction
{
    use GuardsAssetAudit;

    public function execute(CreateAssetAuditDTO $dto): AssetAudit
    {
        $audit = DB::transaction(function () use ($dto): AssetAudit {
            if ($dto->name === '') {
                throw new AssetDomainException('El nombre de la auditoría es obligatorio.');
            }

            $this->validateScope($dto);
            $this->validateDocuments(null);

            if (! $this->userExists($dto->responsibleUserId)) {
                throw AssetDomainException::userNotFound($dto->responsibleUserId);
            }

            if (! $this->userExists($dto->createdBy)) {
                throw AssetDomainException::userNotFound($dto->createdBy);
            }

            if ($dto->scheduledAt !== null && strtotime($dto->scheduledAt) < strtotime('today')) {
                throw new AssetDomainException('La fecha programada no puede ser anterior a hoy.');
            }

            return AssetAudit::query()->create([
                'audit_number' => $this->nextNumber(),
                'name' => $dto->name,
                'description' => $dto->description,
                'scope_type' => $dto->scopeType->value,
                'scope_unit_id' => $dto->scopeUnitId,
                'scope_location_id' => $dto->scopeLocationId,
                'scope_asset_ids' => $dto->scopeAssetIds,
                'status' => AssetAuditStatus::Draft->value,
                'scheduled_at' => $dto->scheduledAt,
                'responsible_user_id' => $dto->responsibleUserId,
                'created_by' => $dto->createdBy,
                'observations' => $dto->observations,
            ]);
        });

        event(new AssetAuditCreated(
            auditId: (int) $audit->id,
            auditNumber: (string) $audit->audit_number,
            performedBy: $dto->createdBy,
        ));

        return $audit;
    }

    private function validateScope(CreateAssetAuditDTO $dto): void
    {
        if ($dto->scopeType === AssetAuditScope::Unit) {
            if ($dto->scopeUnitId === null || app(OrganizationalStructureQueryInterface::class)->getUnit($dto->scopeUnitId) === null) {
                throw AssetDomainException::auditScopeInvalid('la unidad organizativa de alcance no existe');
            }
        }

        if ($dto->scopeType === AssetAuditScope::Location) {
            if ($dto->scopeLocationId === null || ! DB::table('asset_locations')->where('id', $dto->scopeLocationId)->where('is_active', true)->exists()) {
                throw AssetDomainException::auditScopeInvalid('la ubicación de alcance no existe o está inactiva');
            }
        }

        if ($dto->scopeType === AssetAuditScope::Selection) {
            if ($dto->scopeAssetIds === null || $dto->scopeAssetIds === []) {
                throw AssetDomainException::auditScopeInvalid('la selección explícita no contiene activos');
            }

            $found = DB::table('assets')->whereIn('id', $dto->scopeAssetIds)->whereNull('deleted_at')->count();
            if ($found !== count($dto->scopeAssetIds)) {
                throw AssetDomainException::auditScopeInvalid('algunos activos de la selección no existen');
            }
        }

        if ($this->countInScope($dto) === 0) {
            throw AssetDomainException::auditScopeInvalid('el alcance seleccionado no incluye ningún activo inventariable');
        }
    }

    private function countInScope(CreateAssetAuditDTO $dto): int
    {
        $query = DB::table('assets')->whereNull('deleted_at')->where('status', '!=', 'retired');

        if ($dto->scopeType === AssetAuditScope::Unit) {
            $query->where('organizational_unit_id', $dto->scopeUnitId);
        }

        if ($dto->scopeType === AssetAuditScope::Location) {
            $query->where('location_id', $dto->scopeLocationId);
        }

        if ($dto->scopeType === AssetAuditScope::Selection) {
            $query->whereIn('id', $dto->scopeAssetIds ?? []);
        }

        return (int) $query->count();
    }

    private function nextNumber(): string
    {
        $last = AssetAudit::query()->where('audit_number', 'like', 'AUD-%')->orderByDesc('id')->value('audit_number');

        $next = 1;
        if (is_string($last) && preg_match('/AUD-(\d+)/', $last, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        return sprintf('AUD-%06d', $next);
    }
}
