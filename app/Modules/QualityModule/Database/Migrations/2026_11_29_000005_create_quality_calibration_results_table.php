<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_calibration_results', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('calibration_session_id')
                ->unique()
                ->constrained('quality_calibration_sessions')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('consensus_score')->nullable();
            $table->text('consensus_justification')->nullable();
            $table->text('summary');
            $table->text('facilitator_observations')->nullable();
            $table->text('conclusions')->nullable();
            $table->json('snapshot');
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at');
            $table->timestamp('frozen_at');
            $table->timestamps();

            $table->index('generated_at');
            $table->index('frozen_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_calibration_results');
    }
};
