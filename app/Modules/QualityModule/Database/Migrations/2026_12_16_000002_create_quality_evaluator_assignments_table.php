<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_evaluator_assignments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('evaluator_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedSmallInteger('target_evaluations')->nullable();
            $table->foreignId('assigned_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['evaluator_user_id', 'team_id', 'period_start'], 'uq_evaluator_team_period');
            $table->index(['team_id', 'status']);
            $table->index(['evaluator_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_evaluator_assignments');
    }
};
