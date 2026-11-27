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
        if (Schema::hasColumn('organizational_units', 'level') && ! Schema::hasColumn('organizational_units', 'type')) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('DROP INDEX IF EXISTS organizational_units_level_index');
            }

            Schema::table('organizational_units', function (Blueprint $table) {
                $table->renameColumn('level', 'type');
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX IF NOT EXISTS organizational_units_type_index ON organizational_units (type)');
            DB::statement('ALTER TABLE organizational_units DROP CONSTRAINT IF EXISTS organizational_units_code_unique');
            DB::statement('DROP INDEX IF EXISTS organizational_units_code_unique');
            DB::statement('CREATE INDEX IF NOT EXISTS organizational_units_code_index ON organizational_units (code)');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS organizational_units_code_active_unique ON organizational_units (code) WHERE deleted_at IS NULL');
            DB::statement('ALTER TABLE organizational_units DROP CONSTRAINT IF EXISTS organizational_units_parent_not_self');
            DB::statement('ALTER TABLE organizational_units ADD CONSTRAINT organizational_units_parent_not_self CHECK (parent_id IS NULL OR parent_id <> id)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE organizational_units DROP CONSTRAINT IF EXISTS organizational_units_parent_not_self');
            DB::statement('DROP INDEX IF EXISTS organizational_units_code_active_unique');
            DB::statement('DROP INDEX IF EXISTS organizational_units_code_index');
            DB::statement('DROP INDEX IF EXISTS organizational_units_type_index');
            DB::statement('ALTER TABLE organizational_units ADD CONSTRAINT organizational_units_code_unique UNIQUE (code)');
        }

        if (Schema::hasColumn('organizational_units', 'type') && ! Schema::hasColumn('organizational_units', 'level')) {
            Schema::table('organizational_units', function (Blueprint $table) {
                $table->renameColumn('type', 'level');
            });

            if (DB::getDriverName() === 'pgsql') {
                DB::statement('CREATE INDEX IF NOT EXISTS organizational_units_level_index ON organizational_units (level)');
            }
        }
    }
};
