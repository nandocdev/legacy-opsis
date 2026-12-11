<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reparación idempotente: en producción la migración
 * 2026_12_11_add_organizational_unit_to_weekly_team_assignments quedó
 * registrada como ejecutada sin aplicar el cambio. Esta migración completa
 * lo faltante con guards; donde ya existe (dev) es no-op.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weekly_team_assignments', function (Blueprint $table) {
            if (! Schema::hasColumn('weekly_team_assignments', 'organizational_unit_id')) {
                $table->foreignId('organizational_unit_id')
                    ->nullable()
                    ->after('team_id')
                    ->constrained('organizational_units')
                    ->nullOnDelete();
            }

            // Transición Team legacy → OrganizationalUnit: filas solo-organizacionales.
            $table->unsignedBigInteger('team_id')->nullable()->change();
        });

        $indexExists = DB::selectOne(
            "SELECT 1 FROM pg_indexes WHERE indexname = 'ws_team_assignments_unit_idx'"
        ) !== null;

        if (! $indexExists) {
            Schema::table('weekly_team_assignments', function (Blueprint $table) {
                $table->index('organizational_unit_id', 'ws_team_assignments_unit_idx');
            });
        }

        $uniqueExists = DB::selectOne(
            "SELECT 1 FROM pg_constraint WHERE conname = 'ws_unit_assignments_unique'"
        ) !== null;

        if (! $uniqueExists) {
            Schema::table('weekly_team_assignments', function (Blueprint $table) {
                $table->unique(
                    ['weekly_schedule_id', 'organizational_unit_id', 'day_of_week'],
                    'ws_unit_assignments_unique'
                );
            });
        }
    }

    public function down(): void
    {
        $uniqueExists = DB::selectOne(
            "SELECT 1 FROM pg_constraint WHERE conname = 'ws_unit_assignments_unique'"
        ) !== null;

        $indexExists = DB::selectOne(
            "SELECT 1 FROM pg_indexes WHERE indexname = 'ws_team_assignments_unit_idx'"
        ) !== null;

        Schema::table('weekly_team_assignments', function (Blueprint $table) use ($uniqueExists, $indexExists) {
            if ($uniqueExists) {
                $table->dropUnique('ws_unit_assignments_unique');
            }

            if ($indexExists) {
                $table->dropIndex('ws_team_assignments_unit_idx');
            }

            if (Schema::hasColumn('weekly_team_assignments', 'organizational_unit_id')) {
                $table->dropConstrainedForeignId('organizational_unit_id');
            }
        });
    }
};
