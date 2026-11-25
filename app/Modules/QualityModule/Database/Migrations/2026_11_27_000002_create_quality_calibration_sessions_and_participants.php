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
        Schema::create('quality_calibration_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 40)->unique();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('type', 30)->default('internal');
            $table->string('status', 30)->default('draft');
            $table->foreignId('call_record_id')->constrained('call_records')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('queue_id')->constrained('call_queues')->restrictOnDelete();
            $table->foreignUlid('source_evaluation_id')->constrained('quality_evaluations')->restrictOnDelete();
            $table->foreignUlid('form_version_id')->constrained('quality_form_versions')->restrictOnDelete();
            $table->foreignId('facilitator_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('objective')->nullable();
            $table->unsignedSmallInteger('score_threshold')->default(10);
            $table->timestamp('comparison_unlocked_at')->nullable();
            $table->text('closing_notes')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('facilitator_id');
            $table->index('employee_id');
            $table->index('queue_id');
            $table->index('call_record_id');
            $table->index('scheduled_at');
        });

        Schema::create('quality_calibration_participants', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('calibration_session_id')->constrained('quality_calibration_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('role', 30)->default('evaluator');
            $table->string('status', 30)->default('assigned');
            $table->foreignUlid('evaluation_id')->nullable()->unique()->constrained('quality_evaluations')->restrictOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['calibration_session_id', 'user_id'], 'uq_calibration_session_user');
            $table->index('user_id');
            $table->index('status');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                CREATE UNIQUE INDEX quality_calibration_active_source_unique
                ON quality_calibration_sessions (source_evaluation_id)
                WHERE status NOT IN ('completed', 'cancelled')
            SQL);

            DB::statement(<<<'SQL'
                ALTER TABLE quality_calibration_sessions
                ADD CONSTRAINT quality_calibration_sessions_score_threshold_check
                CHECK (score_threshold BETWEEN 0 AND 100)
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_calibration_participants');
        Schema::dropIfExists('quality_calibration_sessions');
    }
};
