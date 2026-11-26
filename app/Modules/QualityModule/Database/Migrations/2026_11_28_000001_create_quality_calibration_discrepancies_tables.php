<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_calibration_discrepancies', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('calibration_session_id')
                ->constrained('quality_calibration_sessions')
                ->cascadeOnDelete();
            $table->foreignUlid('criteria_version_id')
                ->nullable()
                ->constrained('quality_criteria_versions')
                ->restrictOnDelete();
            $table->foreignUlid('red_flag_criteria_id')
                ->nullable()
                ->constrained('quality_red_flag_criteria')
                ->restrictOnDelete();
            $table->string('type', 40);
            $table->string('status', 20)->default('open');
            $table->string('fingerprint', 64)->unique();
            $table->string('title', 255)->nullable();
            $table->text('description')->nullable();
            $table->json('observed_values')->nullable();
            $table->json('difference')->nullable();
            $table->timestamp('detected_at');
            $table->foreignId('detected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('calibration_session_id');
            $table->index('type');
            $table->index('status');
            $table->index('criteria_version_id');
            $table->index('red_flag_criteria_id');
        });

        Schema::create('quality_calibration_discrepancy_participants', function (Blueprint $table) {
            $table->foreignUlid('calibration_discrepancy_id')
                ->constrained('quality_calibration_discrepancies')
                ->cascadeOnDelete();
            $table->foreignUlid('calibration_participant_id')
                ->constrained('quality_calibration_participants')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->primary(
                ['calibration_discrepancy_id', 'calibration_participant_id'],
                'pk_calibration_discrepancy_participant',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_calibration_discrepancy_participants');
        Schema::dropIfExists('quality_calibration_discrepancies');
    }
};
