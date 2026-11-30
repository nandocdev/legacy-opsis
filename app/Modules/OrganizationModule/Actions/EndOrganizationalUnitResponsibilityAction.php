<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Actions;

use App\Modules\OrganizationModule\DTOs\EndOrganizationalUnitResponsibilityDTO;
use App\Modules\OrganizationModule\Events\OrganizationalUnitResponsibilityEnded;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitResponsibilityException;
use App\Modules\OrganizationModule\Models\OrganizationalUnitResponsibility;
use Illuminate\Support\Facades\DB;

class EndOrganizationalUnitResponsibilityAction
{
    public function execute(EndOrganizationalUnitResponsibilityDTO $dto): OrganizationalUnitResponsibility
    {
        $record = DB::transaction(function () use ($dto): OrganizationalUnitResponsibility {
            if (DB::getDriverName() === 'pgsql') {
                DB::select('SELECT pg_advisory_xact_lock(?)', [crc32('org_unit_responsibility_'.$dto->unitId)]);
            }

            $current = OrganizationalUnitResponsibility::query()
                ->where('organizational_unit_id', $dto->unitId)
                ->whereNull('valid_until')
                ->lockForUpdate()
                ->first();

            if ($current === null) {
                throw OrganizationalUnitResponsibilityException::noActiveResponsibility($dto->unitId);
            }

            $from = $current->valid_from->toDateString();
            if ($dto->validUntil < $from) {
                throw OrganizationalUnitResponsibilityException::invalidDateRange($from, $dto->validUntil);
            }

            $payload = [
                'valid_until' => $dto->validUntil,
            ];

            if ($dto->reason !== null && trim($dto->reason) !== '') {
                $payload['reason'] = trim($dto->reason);
            }

            $current->update($payload);

            return $current->fresh();
        });

        event(new OrganizationalUnitResponsibilityEnded(
            unitId: $dto->unitId,
            employeeId: (int) $record->employee_id,
            validUntil: $dto->validUntil,
            endedBy: $dto->endedBy,
            reason: $dto->reason,
        ));

        return $record;
    }
}
