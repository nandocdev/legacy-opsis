<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Atribución organizacional histórica para analítica de Quality.
 *
 * Fuente única de verdad: `employee_organizational_assignments` con
 * semántica semiabierta `[valid_from, valid_until)`. El evento se atribuye
 * según la adscripción vigente en su fecha de negocio (`dteval`), nunca
 * según la adscripción actual del empleado.
 *
 * Opera sobre el nombre literal de la tabla para no introducir dependencias
 * Eloquent entre módulos. Sin adscripción válida el evento queda como no
 * resuelto (`null`): jamás se infiere la unidad actual.
 */
final class HistoricalUnitAttributionQuery
{
    public const ASSIGNMENTS_TABLE = 'employee_organizational_assignments';

    /**
     * Restringe evaluaciones a las atribuibles a la unidad en su `dteval`.
     */
    public function applyEvaluationInUnit(Builder $query, int $unitId, string $dateColumn = 'quality_evaluations.dteval'): Builder
    {
        return $query->whereExists(function ($exists) use ($unitId, $dateColumn): void {
            $exists->select(DB::raw('1'))
                ->from(self::ASSIGNMENTS_TABLE.' as eoa')
                ->whereColumn('eoa.employee_id', 'quality_evaluations.employee_id')
                ->where('eoa.organizational_unit_id', $unitId)
                ->whereRaw("eoa.valid_from <= {$dateColumn}")
                ->whereRaw("(eoa.valid_until IS NULL OR eoa.valid_until > {$dateColumn})");
        });
    }

    /**
     * Empleados adscritos a la unidad en algún momento del rango [from, to].
     * Solo para consultas sin fecha de evento (pendientes, vencidas,
     * elegibilidad): las consultas con `dteval` deben usar el filtro puntual.
     *
     * @return array<int, int>
     */
    public function employeeIdsInUnitRange(int $unitId, string $from, string $to): array
    {
        return DB::table(self::ASSIGNMENTS_TABLE)
            ->where('organizational_unit_id', $unitId)
            ->where('valid_from', '<=', $to)
            ->where(static function ($q) use ($from): void {
                $q->whereNull('valid_until')->orWhere('valid_until', '>', $from);
            })
            ->pluck('employee_id')
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Unidad vigente por evaluación según su fecha de negocio.
     * Las filas sin adscripción válida quedan como `null` (no resuelto).
     *
     * @param  Collection<int, object{id: mixed, employee_id: mixed, dteval: mixed}>  $rows
     * @return array<string, ?int> mapa id de evaluación → id de unidad o null
     */
    public function unitMapForEvaluations(Collection $rows): array
    {
        $usable = $rows->filter(fn ($row): bool => $row->employee_id !== null);
        if ($usable->isEmpty()) {
            return [];
        }

        $dates = $usable->map(fn ($row): string => $this->dateString($row->dteval));
        $min = $dates->min();
        $max = $dates->max();

        $assignments = DB::table(self::ASSIGNMENTS_TABLE)
            ->whereIn('employee_id', $usable->map(fn ($row): int => (int) $row->employee_id)->unique()->values()->all())
            ->where('valid_from', '<=', $max)
            ->where(static function ($q) use ($min): void {
                $q->whereNull('valid_until')->orWhere('valid_until', '>', $min);
            })
            ->orderBy('employee_id')
            ->orderBy('valid_from')
            ->get(['employee_id', 'organizational_unit_id', 'valid_from', 'valid_until']);

        $byEmployee = $assignments->groupBy('employee_id');
        $map = [];

        foreach ($usable as $row) {
            $date = $this->dateString($row->dteval);
            $unitId = null;

            foreach ($byEmployee->get($row->employee_id, collect()) as $assignment) {
                $from = $this->dateString($assignment->valid_from);
                $until = $assignment->valid_until === null ? null : $this->dateString($assignment->valid_until);

                if ($from <= $date && ($until === null || $date < $until)) {
                    $unitId = (int) $assignment->organizational_unit_id;

                    break;
                }
            }

            $map[(string) $row->id] = $unitId;
        }

        return $map;
    }

    private function dateString(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return substr((string) $value, 0, 10);
    }
}
