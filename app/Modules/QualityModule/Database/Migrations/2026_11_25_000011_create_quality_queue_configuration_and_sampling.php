<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_queue_configurations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('queue_id')->unique()->constrained('call_queues')->cascadeOnDelete();
            $table->foreignUlid('form_version_id')->nullable()->constrained('quality_form_versions')->restrictOnDelete();
            $table->string('sampling_strategy', 20)->default('manual');
            $table->boolean('is_active')->default(true);
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->timestamps();
        });

        Schema::create('quality_sampling_targets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('queue_id')->constrained('call_queues')->cascadeOnDelete();
            $table->string('period_type', 20)->default('monthly');
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedSmallInteger('target_per_agent')->nullable();
            $table->unsignedSmallInteger('target_total')->nullable();
            $table->string('strategy', 20)->default('manual');
            $table->json('exclusions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['queue_id', 'period_type', 'period_start'], 'uq_sampling_target_period');
            $table->index(['period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_sampling_targets');
        Schema::dropIfExists('quality_queue_configurations');
    }
};
