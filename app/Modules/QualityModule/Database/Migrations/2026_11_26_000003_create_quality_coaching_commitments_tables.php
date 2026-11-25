<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_coaching_commitments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('coaching_session_id')->constrained('quality_coaching_sessions')->cascadeOnDelete();
            $table->foreignUlid('improvement_plan_id')->nullable()->constrained('quality_improvement_plans')->nullOnDelete();
            $table->text('description');
            $table->foreignId('employee_id')->constrained('employees');
            $table->foreignId('owner_id')->constrained('users');
            $table->date('due_date');
            $table->string('status', 30)->default('pending');
            $table->timestamp('completed_at')->nullable();
            $table->text('completion_evidence')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index('coaching_session_id');
            $table->index('improvement_plan_id');
            $table->index('employee_id');
            $table->index('owner_id');
            $table->index('status');
            $table->index('due_date');
        });

        Schema::create('quality_commitment_progress_entries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('coaching_commitment_id')->constrained('quality_coaching_commitments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30);
            $table->text('progress');
            $table->text('evidence')->nullable();
            $table->timestamps();

            $table->index('coaching_commitment_id');
            $table->index('created_at');
        });

        Schema::create('quality_coaching_session_follow_ups', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('coaching_session_id')->constrained('quality_coaching_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamp('followed_up_at');
            $table->text('progress');
            $table->text('observations')->nullable();
            $table->text('evidence')->nullable();
            $table->text('next_action')->nullable();
            $table->timestamps();

            $table->index('coaching_session_id');
            $table->index('followed_up_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_coaching_session_follow_ups');
        Schema::dropIfExists('quality_commitment_progress_entries');
        Schema::dropIfExists('quality_coaching_commitments');
    }
};
