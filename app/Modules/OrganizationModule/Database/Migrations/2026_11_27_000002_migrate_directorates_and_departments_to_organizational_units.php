<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('organizational_units') || ! Schema::hasTable('directorates') || ! Schema::hasTable('departments')) {
            return;
        }

        $directorateMap = [];

        $directorates = DB::table('directorates')->orderBy('id')->get();
        foreach ($directorates as $index => $directorate) {
            $existing = DB::table('organizational_units')
                ->whereRaw("metadata->>'legacy_table' = 'directorates'")
                ->whereRaw("(metadata->>'legacy_id')::bigint = ?", [$directorate->id])
                ->first();

            if ($existing) {
                $directorateMap[$directorate->id] = $existing->id;

                continue;
            }

            $code = 'DIR-'.str_pad((string) $directorate->id, 3, '0', STR_PAD_LEFT);
            $newId = DB::table('organizational_units')->insertGetId([
                'parent_id' => null,
                'code' => $code,
                'name' => $directorate->name,
                'description' => $directorate->description,
                'type' => 'directorate',
                'sort_order' => $index + 1,
                'is_active' => (bool) $directorate->is_active,
                'metadata' => json_encode([
                    'legacy_table' => 'directorates',
                    'legacy_id' => $directorate->id,
                ]),
                'created_at' => $directorate->created_at ?? now(),
                'updated_at' => $directorate->updated_at ?? now(),
                'deleted_at' => $directorate->deleted_at,
            ]);

            $directorateMap[$directorate->id] = $newId;
        }

        $departments = DB::table('departments')->orderBy('id')->get();
        foreach ($departments as $index => $department) {
            $existing = DB::table('organizational_units')
                ->whereRaw("metadata->>'legacy_table' = 'departments'")
                ->whereRaw("(metadata->>'legacy_id')::bigint = ?", [$department->id])
                ->first();

            if ($existing) {
                continue;
            }

            $code = 'DEP-'.str_pad((string) $department->id, 3, '0', STR_PAD_LEFT);
            $parentId = $directorateMap[$department->directorate_id] ?? null;

            DB::table('organizational_units')->insert([
                'parent_id' => $parentId,
                'code' => $code,
                'name' => $department->name,
                'description' => $department->description,
                'type' => 'department',
                'sort_order' => $index + 1,
                'is_active' => (bool) ($department->is_active ?? true),
                'metadata' => json_encode([
                    'legacy_table' => 'departments',
                    'legacy_id' => $department->id,
                    'legacy_directorate_id' => $department->directorate_id,
                ]),
                'created_at' => $department->created_at ?? now(),
                'updated_at' => $department->updated_at ?? now(),
                'deleted_at' => $department->deleted_at,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('organizational_units')) {
            return;
        }

        DB::table('organizational_units')
            ->whereRaw("metadata->>'legacy_table' IN ('directorates', 'departments')")
            ->delete();
    }
};
