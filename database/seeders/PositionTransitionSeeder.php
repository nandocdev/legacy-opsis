<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PositionTransitionSeeder extends Seeder
{
    /**
     * @return array{
     *     update: list<array{position_id: int, position_code: string, target_unit_id: int}>,
     *     preserved: int,
     *     pending: list<array{position_id: int, position_code: string, reason: string}>
     * }
     */
    public function diagnose(): array
    {
        $report = [
            'update' => [],
            'preserved' => 0,
            'pending' => [],
        ];

        if (! Schema::hasTable('positions') || ! Schema::hasColumn('positions', 'organizational_unit_id')) {
            return $report;
        }

        $unitByDepId = DB::table('organizational_units')
            ->whereNull('deleted_at')
            ->whereRaw("metadata->>'legacy_table' = 'departments'")
            ->get(['id', DB::raw("(metadata->>'legacy_id')::bigint AS legacy_id")])
            ->pluck('id', 'legacy_id')
            ->all();

        $positions = DB::table('positions')->orderBy('id')->get(['id', 'position_code', 'department_id', 'organizational_unit_id']);

        foreach ($positions as $pos) {
            if ($pos->organizational_unit_id !== null) {
                $report['preserved']++;

                continue;
            }

            if ($pos->department_id === null) {
                $report['pending'][] = [
                    'position_id' => (int) $pos->id,
                    'position_code' => (string) $pos->position_code,
                    'reason' => 'Cargo sin department_id ni organizational_unit_id.',
                ];

                continue;
            }

            $unitId = $unitByDepId[$pos->department_id] ?? null;
            if ($unitId === null) {
                $report['pending'][] = [
                    'position_id' => (int) $pos->id,
                    'position_code' => (string) $pos->position_code,
                    'reason' => "Sin unidad organizacional mapeada para department_id={$pos->department_id}.",
                ];

                continue;
            }

            $report['update'][] = [
                'position_id' => (int) $pos->id,
                'position_code' => (string) $pos->position_code,
                'target_unit_id' => (int) $unitId,
            ];
        }

        return $report;
    }

    /**
     * @return array{updated: int, preserved: int, pending: list<array{position_id: int, position_code: string, reason: string}>}
     */
    public function run(): array
    {
        $diagnosis = $this->diagnose();
        $updated = 0;

        if ($diagnosis['update'] !== []) {
            DB::transaction(function () use ($diagnosis, &$updated): void {
                foreach ($diagnosis['update'] as $item) {
                    $affected = DB::table('positions')
                        ->where('id', $item['position_id'])
                        ->whereNull('organizational_unit_id')
                        ->update([
                            'organizational_unit_id' => $item['target_unit_id'],
                            'updated_at' => now(),
                        ]);

                    $updated += (int) $affected;
                }
            });
        }

        return [
            'updated' => $updated,
            'preserved' => $diagnosis['preserved'],
            'pending' => $diagnosis['pending'],
        ];
    }
}
