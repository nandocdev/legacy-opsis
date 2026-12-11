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
        Schema::create('analytics_processing_runs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('process_type', 50)->comment('interval-metrics|datamart|daily-kpis');
            $table->string('status', 20)->default('pending');
            $table->date('period_from');
            $table->date('period_to');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedBigInteger('duration_ms')->nullable();
            $table->unsignedInteger('records_read')->default(0);
            $table->unsignedInteger('records_created')->default(0);
            $table->unsignedInteger('records_updated')->default(0);
            $table->unsignedInteger('records_skipped')->default(0);
            $table->unsignedInteger('error_count')->default(0);
            $table->text('error_summary')->nullable();
            $table->jsonb('parameters')->nullable();
            $table->ulid('parent_run_id')->nullable()->comment('Run origen en caso de reproceso');
            $table->string('triggered_by', 100)->nullable()->comment('scheduler|command|user:email');
            $table->string('rules_version', 50)->nullable();
            $table->timestamps();

            $table->index(['process_type', 'period_from', 'period_to'], 'processing_runs_history_idx');
            $table->index('status', 'processing_runs_status_idx');
            $table->index('parent_run_id', 'processing_runs_parent_idx');
        });

        $table = 'analytics_processing_runs';

        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT processing_runs_parent_fk FOREIGN KEY (parent_run_id) REFERENCES {$table} (id) ON DELETE SET NULL");

        // Impide dos ejecuciones simultáneas del mismo proceso y período.
        // El historial se conserva: solo una fila 'running' por (proceso, período).
        DB::statement("CREATE UNIQUE INDEX processing_runs_no_overlap_unique ON {$table} (process_type, period_from, period_to) WHERE status = 'running'");
    }

    public function down(): void
    {
        Schema::table('analytics_processing_runs', function (Blueprint $table) {
            $table->dropForeign('processing_runs_parent_fk');
        });

        DB::statement('DROP INDEX IF EXISTS processing_runs_no_overlap_unique');

        Schema::dropIfExists('analytics_processing_runs');
    }
};
