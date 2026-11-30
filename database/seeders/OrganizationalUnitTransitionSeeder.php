<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrganizationalUnitTransitionSeeder extends Seeder
{
    /**
     * @return array{
     *     create: list<array{legacy_table: string, legacy_id: int, code: string, name: string, type: string}>,
     *     preserved: int,
     *     conflicts: list<array{legacy_table: string, legacy_id: int, reason: string}>
     * }
     */
    public function diagnose(): array
    {
        $report = [
            'create' => [],
            'preserved' => 0,
            'conflicts' => [],
        ];

        if (! Schema::hasTable('organizational_units')) {
            return $report;
        }

        $existingByLegacy = DB::table('organizational_units')
            ->whereRaw("metadata->>'legacy_table' IN ('directorates', 'departments')")
            ->get(['id', 'code', DB::raw("metadata->>'legacy_table' AS legacy_table"), DB::raw("(metadata->>'legacy_id')::bigint AS legacy_id")]);

        $mappedDirectorates = [];
        $mappedDepartments = [];
        foreach ($existingByLegacy as $row) {
            if ($row->legacy_table === 'directorates') {
                $mappedDirectorates[(int) $row->legacy_id] = (int) $row->id;
            } elseif ($row->legacy_table === 'departments') {
                $mappedDepartments[(int) $row->legacy_id] = (int) $row->id;
            }
        }

        $activeCodes = DB::table('organizational_units')
            ->whereNull('deleted_at')
            ->pluck('id', 'code')
            ->all();

        if (Schema::hasTable('directorates')) {
            $directorates = DB::table('directorates')->orderBy('id')->get();
            foreach ($directorates as $dir) {
                if (isset($mappedDirectorates[(int) $dir->id])) {
                    $report['preserved']++;

                    continue;
                }

                $code = 'DIR-'.str_pad((string) $dir->id, 3, '0', STR_PAD_LEFT);
                if (isset($activeCodes[$code])) {
                    $report['conflicts'][] = [
                        'legacy_table' => 'directorates',
                        'legacy_id' => (int) $dir->id,
                        'reason' => "Código '{$code}' ya existe en organizational_units sin mapeo legacy.",
                    ];

                    continue;
                }

                $report['create'][] = [
                    'legacy_table' => 'directorates',
                    'legacy_id' => (int) $dir->id,
                    'code' => $code,
                    'name' => (string) $dir->name,
                    'type' => 'directorate',
                ];
            }
        }

        if (Schema::hasTable('departments')) {
            $departments = DB::table('departments')->orderBy('id')->get();
            foreach ($departments as $dep) {
                if (isset($mappedDepartments[(int) $dep->id])) {
                    $report['preserved']++;

                    continue;
                }

                $code = 'DEP-'.str_pad((string) $dep->id, 3, '0', STR_PAD_LEFT);
                if (isset($activeCodes[$code])) {
                    $report['conflicts'][] = [
                        'legacy_table' => 'departments',
                        'legacy_id' => (int) $dep->id,
                        'reason' => "Código '{$code}' ya existe en organizational_units sin mapeo legacy.",
                    ];

                    continue;
                }

                $report['create'][] = [
                    'legacy_table' => 'departments',
                    'legacy_id' => (int) $dep->id,
                    'code' => $code,
                    'name' => (string) $dep->name,
                    'type' => 'department',
                ];
            }
        }

        return $report;
    }

    /**
     * @return array{created: int, preserved: int, conflicts: list<array{legacy_table: string, legacy_id: int, reason: string}>}
     */
    public function run(): array
    {
        $diagnosis = $this->diagnose();
        $created = 0;

        if ($diagnosis['create'] !== []) {
            DB::transaction(function () use (&$created): void {
                $directorateMap = DB::table('organizational_units')
                    ->whereRaw("metadata->>'legacy_table' = 'directorates'")
                    ->get(['id', DB::raw("(metadata->>'legacy_id')::bigint AS legacy_id")])
                    ->pluck('id', 'legacy_id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->all();

                if (Schema::hasTable('directorates')) {
                    $directorates = DB::table('directorates')->orderBy('id')->get();
                    foreach ($directorates as $index => $dir) {
                        if (isset($directorateMap[(int) $dir->id])) {
                            continue;
                        }

                        $code = 'DIR-'.str_pad((string) $dir->id, 3, '0', STR_PAD_LEFT);
                        if (DB::table('organizational_units')->whereNull('deleted_at')->where('code', $code)->exists()) {
                            continue;
                        }

                        $newId = DB::table('organizational_units')->insertGetId([
                            'parent_id' => null,
                            'code' => $code,
                            'name' => $dir->name,
                            'description' => $dir->description,
                            'type' => 'directorate',
                            'sort_order' => $index + 1,
                            'is_active' => (bool) $dir->is_active,
                            'metadata' => json_encode([
                                'legacy_table' => 'directorates',
                                'legacy_id' => (int) $dir->id,
                            ]),
                            'created_at' => $dir->created_at ?? now(),
                            'updated_at' => $dir->updated_at ?? now(),
                            'deleted_at' => $dir->deleted_at ?? null,
                        ]);

                        $directorateMap[(int) $dir->id] = (int) $newId;
                        $created++;
                    }
                }

                if (Schema::hasTable('departments')) {
                    $departmentMap = DB::table('organizational_units')
                        ->whereRaw("metadata->>'legacy_table' = 'departments'")
                        ->get(['id', DB::raw("(metadata->>'legacy_id')::bigint AS legacy_id")])
                        ->pluck('id', 'legacy_id')
                        ->all();

                    $departments = DB::table('departments')->orderBy('id')->get();
                    foreach ($departments as $index => $dep) {
                        if (isset($departmentMap[(int) $dep->id])) {
                            continue;
                        }

                        $code = 'DEP-'.str_pad((string) $dep->id, 3, '0', STR_PAD_LEFT);
                        if (DB::table('organizational_units')->whereNull('deleted_at')->where('code', $code)->exists()) {
                            continue;
                        }

                        DB::table('organizational_units')->insert([
                            'parent_id' => $directorateMap[(int) $dep->directorate_id] ?? null,
                            'code' => $code,
                            'name' => $dep->name,
                            'description' => $dep->description,
                            'type' => 'department',
                            'sort_order' => $index + 1,
                            'is_active' => (bool) ($dep->is_active ?? true),
                            'metadata' => json_encode([
                                'legacy_table' => 'departments',
                                'legacy_id' => (int) $dep->id,
                                'legacy_directorate_id' => (int) $dep->directorate_id,
                            ]),
                            'created_at' => $dep->created_at ?? now(),
                            'updated_at' => $dep->updated_at ?? now(),
                            'deleted_at' => $dep->deleted_at ?? null,
                        ]);

                        $created++;
                    }
                }
            });
        }

        return [
            'created' => $created,
            'preserved' => $diagnosis['preserved'],
            'conflicts' => $diagnosis['conflicts'],
        ];
    }
}
