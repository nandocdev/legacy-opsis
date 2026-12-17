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
        // Idempotente: en producción la columna pudo crearse vía reparación.
        Schema::table('weekly_team_assignments', function (Blueprint $table) {
            if (! Schema::hasColumn('weekly_team_assignments', 'organizational_unit_id')) {
                $table->foreignId('organizational_unit_id')
                    ->nullable()
                    ->after('team_id')
                    ->constrained('organizational_units')
                    ->nullOnDelete();
            }
            // Transición Team legacy → OrganizationalUnit: permitir filas solo-organizacionales.
            $table->unsignedBigInteger('team_id')->nullable()->change();
        });

        $uniqueExists = DB::selectOne(
            "SELECT 1 FROM pg_constraint WHERE conname = 'ws_unit_assignments_unique'"
        ) !== null;

        $indexExists = DB::selectOne(
            "SELECT 1 FROM pg_indexes WHERE indexname = 'ws_team_assignments_unit_idx'"
        ) !== null;

        Schema::table('weekly_team_assignments', function (Blueprint $table) use ($uniqueExists, $indexExists) {
            if (! $uniqueExists) {
                $table->unique(
                    ['weekly_schedule_id', 'organizational_unit_id', 'day_of_week'],
                    'ws_unit_assignments_unique'
                );
            }

            if (! $indexExists) {
                $table->index('organizational_unit_id', 'ws_team_assignments_unit_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('weekly_team_assignments', function (Blueprint $table) {
            $table->dropUnique('ws_unit_assignments_unique');
            $table->dropIndex('ws_team_assignments_unit_idx');
            $table->dropConstrainedForeignId('organizational_unit_id');
            $table->unsignedBigInteger('team_id')->nullable(false)->change();
        });
    }
};
