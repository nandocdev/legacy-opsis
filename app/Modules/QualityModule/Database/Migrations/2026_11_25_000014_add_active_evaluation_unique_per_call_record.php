<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX quality_evaluations_active_call_record_unique
            ON quality_evaluations (call_record_id)
            WHERE call_record_id IS NOT NULL
              AND deleted_at IS NULL
              AND status <> 'voided'
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS quality_evaluations_active_call_record_unique');
    }
};
