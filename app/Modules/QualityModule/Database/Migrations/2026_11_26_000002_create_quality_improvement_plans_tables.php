<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_improvement_plans', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('employee_id')->constrained('employees');
            $table->foreignId('owner_id')->constrained('users');
            $table->string('title');
            $table->text('problem');
            $table->text('objective');
            $table->string('indicator', 255);
            $table->string('initial_value', 100)->nullable();
            $table->string('target_value', 100)->nullable();
            $table->string('status', 30)->default('draft');
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('result_notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index('employee_id');
            $table->index('owner_id');
            $table->index('status');
            $table->index('due_date');
        });

        Schema::create('quality_improvement_plan_evaluations', function (Blueprint $table) {
            $table->foreignUlid('improvement_plan_id')->constrained('quality_improvement_plans')->cascadeOnDelete();
            $table->foreignUlid('evaluation_id')->constrained('quality_evaluations')->restrictOnDelete();
            $table->timestamps();

            $table->primary(['improvement_plan_id', 'evaluation_id'], 'pk_plan_evaluation');
        });

        Schema::create('quality_improvement_plan_sessions', function (Blueprint $table) {
            $table->foreignUlid('improvement_plan_id')->constrained('quality_improvement_plans')->cascadeOnDelete();
            $table->foreignUlid('coaching_session_id')->constrained('quality_coaching_sessions')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['improvement_plan_id', 'coaching_session_id'], 'pk_plan_coaching_session');
        });

        Schema::create('quality_improvement_plan_actions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('improvement_plan_id')->constrained('quality_improvement_plans')->cascadeOnDelete();
            $table->text('description');
            $table->foreignId('owner_id')->constrained('users');
            $table->date('due_date')->nullable();
            $table->string('status', 30)->default('pending');
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('improvement_plan_id');
            $table->index('owner_id');
            $table->index('status');
        });

        Schema::create('quality_improvement_plan_follow_ups', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('improvement_plan_id')->constrained('quality_improvement_plans')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamp('followed_up_at');
            $table->text('progress');
            $table->text('observations')->nullable();
            $table->text('evidence')->nullable();
            $table->text('next_action')->nullable();
            $table->timestamps();

            $table->index('improvement_plan_id');
            $table->index('followed_up_at');
        });

        Schema::create('quality_improvement_verifications', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('improvement_plan_id')->constrained('quality_improvement_plans')->cascadeOnDelete();
            $table->foreignUlid('evaluation_id')->nullable()->constrained('quality_evaluations')->nullOnDelete();
            $table->foreignId('verified_by')->constrained('users');
            $table->timestamp('verified_at');
            $table->string('result', 30);
            $table->text('evidence')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('improvement_plan_id');
            $table->index('result');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_improvement_verifications');
        Schema::dropIfExists('quality_improvement_plan_follow_ups');
        Schema::dropIfExists('quality_improvement_plan_actions');
        Schema::dropIfExists('quality_improvement_plan_sessions');
        Schema::dropIfExists('quality_improvement_plan_evaluations');
        Schema::dropIfExists('quality_improvement_plans');
    }
};
