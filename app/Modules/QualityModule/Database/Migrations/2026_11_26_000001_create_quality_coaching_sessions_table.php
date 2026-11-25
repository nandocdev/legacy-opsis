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
        Schema::create('quality_coaching_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('evaluation_id')->constrained('quality_evaluations')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees');
            $table->foreignId('owner_id')->constrained('users');
            $table->string('status', 30)->default('pending');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('follow_up_at')->nullable();
            $table->text('strengths')->nullable();
            $table->text('opportunities')->nullable();
            $table->text('supervisor_notes')->nullable();
            $table->text('agreements')->nullable();
            $table->boolean('agent_acknowledged')->default(false);
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index('employee_id');
            $table->index('owner_id');
            $table->index('status');
            $table->index('scheduled_at');
            $table->index('follow_up_at');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                CREATE UNIQUE INDEX quality_coaching_active_evaluation_unique
                ON quality_coaching_sessions (evaluation_id)
                WHERE status NOT IN ('cancelled', 'closed')
            SQL);
        }

        Schema::create('quality_coaching_session_criteria', function (Blueprint $table) {
            $table->foreignUlid('coaching_session_id')->constrained('quality_coaching_sessions')->cascadeOnDelete();
            $table->foreignUlid('evaluation_score_id')->constrained('quality_evaluation_scores')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['coaching_session_id', 'evaluation_score_id'], 'pk_coaching_session_score');
        });

        Schema::create('quality_coaching_session_red_flags', function (Blueprint $table) {
            $table->foreignUlid('coaching_session_id')->constrained('quality_coaching_sessions')->cascadeOnDelete();
            $table->foreignUlid('red_flag_criteria_id')->constrained('quality_red_flag_criteria')->restrictOnDelete();
            $table->timestamps();

            $table->primary(['coaching_session_id', 'red_flag_criteria_id'], 'pk_coaching_session_red_flag');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_coaching_session_red_flags');
        Schema::dropIfExists('quality_coaching_session_criteria');
        Schema::dropIfExists('quality_coaching_sessions');
    }
};
