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
        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->string('evaluation_purpose', 20)
                ->default('operational')
                ->after('form_version_id')
                ->index();
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS quality_evaluations_active_call_record_unique');

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX quality_evaluations_active_operational_call_unique
            ON quality_evaluations (call_record_id)
            WHERE call_record_id IS NOT NULL
              AND deleted_at IS NULL
              AND status <> 'voided'
              AND evaluation_purpose = 'operational'
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS quality_evaluations_active_operational_call_unique');
        }

        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->dropIndex(['evaluation_purpose']);
            $table->dropColumn('evaluation_purpose');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                CREATE UNIQUE INDEX quality_evaluations_active_call_record_unique
                ON quality_evaluations (call_record_id)
                WHERE call_record_id IS NOT NULL
                  AND deleted_at IS NULL
                  AND status <> 'voided'
            SQL);
        }
    }
};
