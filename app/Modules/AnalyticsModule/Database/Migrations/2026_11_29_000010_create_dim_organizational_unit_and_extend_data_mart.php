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
        if (! Schema::hasTable('dim_organizational_unit')) {
            Schema::create('dim_organizational_unit', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organizational_unit_id')->unique();
                $table->string('code', 50)->nullable();
                $table->string('name');
                $table->string('unit_type', 50)->nullable();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('dim_employee')) {
            Schema::table('dim_employee', function (Blueprint $table) {
                if (! Schema::hasColumn('dim_employee', 'organizational_unit_id')) {
                    $table->unsignedBigInteger('organizational_unit_id')->nullable()->after('department_name');
                }
                if (! Schema::hasColumn('dim_employee', 'organizational_unit_name')) {
                    $table->string('organizational_unit_name')->nullable()->after('organizational_unit_id');
                }
            });
        }

        foreach (['fact_calls', 'fact_schedule', 'fact_quality', 'fact_absence', 'fact_agent_interval', 'daily_kpis', 'analytics_employee_snapshot'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'organizational_unit_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->unsignedBigInteger('organizational_unit_id')->nullable();
                    $table->index('organizational_unit_id', "{$tableName}_org_unit_idx");
                });
            }
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS fact_calls_source_call_unique ON fact_calls (source_call_id)');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS fact_quality_source_evaluation_unique ON fact_quality (source_evaluation_id)');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS fact_schedule_date_interval_emp_unique ON fact_schedule (dim_date_id, dim_interval_id, dim_employee_id)');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS fact_agent_interval_date_interval_emp_unique ON fact_agent_interval (dim_date_id, dim_interval_id, dim_employee_id)');

            DB::statement('ALTER TABLE daily_kpis DROP CONSTRAINT IF EXISTS daily_kpis_unique');
            DB::statement('DROP INDEX IF EXISTS daily_kpis_unique');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS daily_kpis_unique ON daily_kpis (evaluation_date, granularity, dim_employee_id, dim_team_id, organizational_unit_id, dim_queue_id) NULLS NOT DISTINCT');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS fact_calls_source_call_unique');
            DB::statement('DROP INDEX IF EXISTS fact_quality_source_evaluation_unique');
            DB::statement('DROP INDEX IF EXISTS fact_schedule_date_interval_emp_unique');
            DB::statement('DROP INDEX IF EXISTS fact_agent_interval_date_interval_emp_unique');
            DB::statement('DROP INDEX IF EXISTS daily_kpis_unique');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS daily_kpis_unique ON daily_kpis (evaluation_date, granularity, dim_employee_id, dim_team_id, dim_queue_id)');
        }

        foreach (['fact_calls', 'fact_schedule', 'fact_quality', 'fact_absence', 'fact_agent_interval', 'daily_kpis', 'analytics_employee_snapshot'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'organizational_unit_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->dropIndex("{$tableName}_org_unit_idx");
                    $table->dropColumn('organizational_unit_id');
                });
            }
        }

        if (Schema::hasTable('dim_employee')) {
            Schema::table('dim_employee', function (Blueprint $table) {
                foreach (['organizational_unit_name', 'organizational_unit_id'] as $col) {
                    if (Schema::hasColumn('dim_employee', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('dim_organizational_unit');
    }
};
