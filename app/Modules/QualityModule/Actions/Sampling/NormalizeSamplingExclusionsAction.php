<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Sampling;

use App\Modules\ConnectModule\Models\CaseSubtype;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Services\QualityAccessService;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;

final class NormalizeSamplingExclusionsAction
{
    public function __construct(
        private QualityAccessService $access,
    ) {}

    /**
     * Normaliza, deduplica y valida en servidor las exclusiones estructuradas de muestreo.
     *
     * @param  array<string, mixed>|array<int, mixed>|null  $raw
     * @return array{employee_ids: array<int, int>, case_subtype_ids: array<int, int>, phones: array<int, string>}|null
     */
    public function execute(?array $raw, ?User $actor = null): ?array
    {
        if ($raw === null || $raw === []) {
            return null;
        }

        $isAssoc = array_keys($raw) !== range(0, count($raw) - 1);

        $rawEmployeeIds = $isAssoc ? (array) ($raw['employee_ids'] ?? []) : [];
        $rawSubtypeIds = $isAssoc ? (array) ($raw['case_subtype_ids'] ?? []) : [];
        $rawPhones = $isAssoc ? (array) ($raw['phones'] ?? []) : $raw;

        $employeeIds = $this->normalizeIds($rawEmployeeIds, 'empleado');
        $subtypeIds = $this->normalizeIds($rawSubtypeIds, 'subtipo');
        $phones = $this->normalizePhones($rawPhones);

        if ($employeeIds !== []) {
            $existingEmployeeIds = Employee::whereIn('id', $employeeIds)->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $missing = array_diff($employeeIds, $existingEmployeeIds);

            if ($missing !== []) {
                throw new InvalidArgumentException('Uno o más empleados seleccionados para exclusión no existen.');
            }

            if ($actor !== null && ! $this->access->hasGlobalScope($actor)) {
                $hasLinkage = $this->access->teamIdsFor($actor)->isNotEmpty()
                    || Employee::where('user_id', $actor->id)->exists();

                if ($hasLinkage) {
                    $visibleIds = $this->access->employeesVisibleTo($actor)
                        ->whereIn('id', $employeeIds)
                        ->pluck('id')
                        ->map(fn ($id): int => (int) $id)
                        ->all();

                    if (count($visibleIds) !== count($employeeIds)) {
                        throw new AuthorizationException('No tiene alcance para excluir uno o más empleados seleccionados.');
                    }
                }
            }
        }

        if ($subtypeIds !== []) {
            $existingSubtypes = CaseSubtype::whereIn('id', $subtypeIds)->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $missing = array_diff($subtypeIds, $existingSubtypes);

            if ($missing !== []) {
                throw new InvalidArgumentException('Uno o más subtipos de caso seleccionados para exclusión no existen.');
            }
        }

        if ($employeeIds === [] && $subtypeIds === [] && $phones === []) {
            return null;
        }

        return [
            'employee_ids' => $employeeIds,
            'case_subtype_ids' => $subtypeIds,
            'phones' => $phones,
        ];
    }

    /**
     * @param  array<int, mixed>  $values
     * @return array<int, int>
     */
    private function normalizeIds(array $values, string $label): array
    {
        $ids = [];

        foreach ($values as $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if (! is_numeric($value) || (int) $value <= 0) {
                throw new InvalidArgumentException("El identificador de {$label} en exclusiones es inválido.");
            }

            $id = (int) $value;
            $ids[$id] = $id;
        }

        $result = array_values($ids);
        sort($result);

        return $result;
    }

    /**
     * @param  array<int, mixed>  $values
     * @return array<int, string>
     */
    private function normalizePhones(array $values): array
    {
        $phones = [];

        foreach ($values as $value) {
            $clean = trim((string) $value);

            if ($clean === '') {
                continue;
            }

            if (! preg_match('/^[0-9+\-\s()]{3,30}$/', $clean)) {
                throw new InvalidArgumentException("El formato del teléfono '{$clean}' en exclusiones es inválido.");
            }

            $phones[$clean] = $clean;
        }

        return array_values($phones);
    }
}
