<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('positions', 'organizational_unit_id')) {
            Schema::table('positions', function (Blueprint $table) {
                $table->foreignId('organizational_unit_id')
                    ->nullable()
                    ->after('department_id')
                    ->constrained('organizational_units')
                    ->onDelete('set null');
                $table->index('organizational_unit_id', 'positions_organizational_unit_idx');
            });
        }

        if (Schema::hasColumn('positions', 'department_id')) {
            Schema::table('positions', function (Blueprint $table) {
                $table->foreignId('department_id')->nullable()->change();
            });
        }

        $unitByDepId = DB::table('organizational_units')
            ->whereNull('deleted_at')
            ->whereRaw("metadata->>'legacy_table' = 'departments'")
            ->get(['id', DB::raw("(metadata->>'legacy_id')::bigint AS legacy_id")])
            ->pluck('id', 'legacy_id');

        DB::table('positions')
            ->whereNotNull('department_id')
            ->whereNull('organizational_unit_id')
            ->orderBy('id')
            ->each(function (object $pos) use ($unitByDepId): void {
                $unitId = $unitByDepId[$pos->department_id] ?? null;
                if ($unitId !== null) {
                    DB::table('positions')
                        ->where('id', $pos->id)
                        ->update(['organizational_unit_id' => $unitId]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('positions', 'organizational_unit_id')) {
            Schema::table('positions', function (Blueprint $table) {
                $table->dropForeign(['organizational_unit_id']);
                $table->dropIndex('positions_organizational_unit_idx');
                $table->dropColumn('organizational_unit_id');
            });
        }
    }
};
