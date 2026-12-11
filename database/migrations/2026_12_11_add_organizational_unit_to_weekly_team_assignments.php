<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weekly_team_assignments', function (Blueprint $table) {
            $table->foreignId('organizational_unit_id')
                ->nullable()
                ->after('team_id')
                ->constrained('organizational_units')
                ->nullOnDelete();
            // Transición Team legacy → OrganizationalUnit: permitir filas solo-organizacionales.
            $table->unsignedBigInteger('team_id')->nullable()->change();
        });

        Schema::table('weekly_team_assignments', function (Blueprint $table) {
            $table->unique(
                ['weekly_schedule_id', 'organizational_unit_id', 'day_of_week'],
                'ws_unit_assignments_unique'
            );
            $table->index('organizational_unit_id', 'ws_team_assignments_unit_idx');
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
