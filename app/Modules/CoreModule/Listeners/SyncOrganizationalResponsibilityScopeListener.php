<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Listeners;

use App\Modules\CoreModule\Actions\GrantOrganizationalScopeAction;
use App\Modules\CoreModule\Actions\RevokeOrganizationalScopeAction;
use App\Modules\CoreModule\DTOs\GrantOrganizationalScopeDTO;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Events\OrganizationalUnitResponsibilityEnded;
use App\Modules\OrganizationModule\Events\OrganizationalUnitResponsibleAssigned;
use App\Modules\OrganizationModule\Events\OrganizationalUnitResponsibleChanged;
use App\Shared\Contracts\Employees\EmployeeDirectoryQueryInterface;

/**
 * Coordina scopes derivados de responsabilidades organizacionales sin otorgar
 * permisos RBAC ni acceso global o jerárquico implícito, y preservando scopes independientes.
 */
class SyncOrganizationalResponsibilityScopeListener
{
    public function __construct(
        private readonly EmployeeDirectoryQueryInterface $employeeDirectory,
        private readonly GrantOrganizationalScopeAction $grantAction,
        private readonly RevokeOrganizationalScopeAction $revokeAction,
    ) {}

    public function handleAssigned(OrganizationalUnitResponsibleAssigned $event): void
    {
        if (! (bool) config('core.auto_grant_responsibility_scope', false)) {
            return;
        }

        $this->grantDerivedUnitScope(
            employeeId: $event->employeeId,
            unitId: $event->unitId,
            validFrom: $event->validFrom,
            validUntil: $event->validUntil,
            grantedBy: $event->assignedBy,
        );
    }

    public function handleChanged(OrganizationalUnitResponsibleChanged $event): void
    {
        $this->revokeOrScheduleEndForDerivedUnitScopes(
            employeeId: $event->previousEmployeeId,
            unitId: $event->unitId,
            effectiveDate: $event->validFrom,
            actorId: $event->assignedBy,
        );

        if ((bool) config('core.auto_grant_responsibility_scope', false)) {
            $this->grantDerivedUnitScope(
                employeeId: $event->newEmployeeId,
                unitId: $event->unitId,
                validFrom: $event->validFrom,
                validUntil: null,
                grantedBy: $event->assignedBy,
            );
        }
    }

    public function handleEnded(OrganizationalUnitResponsibilityEnded $event): void
    {
        $this->revokeOrScheduleEndForDerivedUnitScopes(
            employeeId: $event->employeeId,
            unitId: $event->unitId,
            effectiveDate: $event->validUntil,
            actorId: $event->endedBy,
        );
    }

    private function grantDerivedUnitScope(
        int $employeeId,
        int $unitId,
        string $validFrom,
        ?string $validUntil,
        ?int $grantedBy,
    ): void {
        $employee = $this->employeeDirectory->findById($employeeId);
        if ($employee === null || $employee->userId === null) {
            return;
        }

        $marker = $this->derivedMarker($unitId);

        $alreadyExists = UserOrganizationalScope::query()
            ->where('user_id', $employee->userId)
            ->where('organizational_unit_id', $unitId)
            ->where('reason', $marker)
            ->whereNull('revoked_at')
            ->exists();

        if ($alreadyExists) {
            return;
        }

        $this->grantAction->execute(new GrantOrganizationalScopeDTO(
            userId: $employee->userId,
            organizationalUnitId: $unitId,
            includeDescendants: false,
            validFrom: $validFrom,
            validUntil: $validUntil,
            grantedBy: $grantedBy,
            reason: $marker,
        ));
    }

    private function revokeOrScheduleEndForDerivedUnitScopes(int $employeeId, int $unitId, string $effectiveDate, ?int $actorId): void
    {
        $employee = $this->employeeDirectory->findById($employeeId);
        if ($employee === null || $employee->userId === null) {
            return;
        }

        $marker = $this->derivedMarker($unitId);
        $today = now()->toDateString();

        $derivedScopes = UserOrganizationalScope::query()
            ->where('user_id', $employee->userId)
            ->where('organizational_unit_id', $unitId)
            ->where('reason', $marker)
            ->whereNull('revoked_at')
            ->get();

        foreach ($derivedScopes as $scope) {
            // Si la finalización o el relevo es futuro y respeta valid_from, el responsable conserva vigencia hasta la fecha efectiva
            if ($effectiveDate > $today && $effectiveDate >= $scope->valid_from->toDateString()) {
                $scope->update([
                    'valid_until' => $effectiveDate,
                ]);

                continue;
            }

            $this->revokeAction->execute(
                scopeId: (int) $scope->id,
                revokedBy: $actorId,
                reason: $marker.' (responsabilidad finalizada)',
            );
        }
    }

    private function derivedMarker(int $unitId): string
    {
        return "auto:unit_responsibility:{$unitId}";
    }
}
