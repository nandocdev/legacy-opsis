<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_calibration_agreements', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('calibration_session_id')
                ->constrained('quality_calibration_sessions')
                ->cascadeOnDelete();
            $table->foreignUlid('criteria_version_id')
                ->nullable()
                ->constrained('quality_criteria_versions')
                ->restrictOnDelete();
            $table->string('outcome', 30);
            $table->string('status', 20)->default('recorded');
            $table->text('interpretation');
            $table->string('agreed_answer', 30)->nullable();
            $table->text('justification');
            $table->text('evidence')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at');
            $table->timestamps();

            $table->index('calibration_session_id');
            $table->index('criteria_version_id');
            $table->index('outcome');
            $table->index('status');
            $table->index('decided_at');
        });

        Schema::create('quality_calibration_agreement_stances', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('calibration_agreement_id')
                ->constrained('quality_calibration_agreements')
                ->cascadeOnDelete();
            $table->foreignUlid('calibration_participant_id')
                ->constrained('quality_calibration_participants')
                ->cascadeOnDelete();
            $table->string('stance', 20);
            $table->text('justification')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('responded_at');
            $table->timestamps();

            $table->unique(
                ['calibration_agreement_id', 'calibration_participant_id'],
                'uq_calibration_agreement_participant',
            );
            $table->index('stance');
            $table->index('responded_at');
        });

        Schema::create('quality_calibration_agreement_discrepancies', function (Blueprint $table) {
            $table->foreignUlid('calibration_agreement_id')
                ->constrained('quality_calibration_agreements')
                ->cascadeOnDelete();
            $table->foreignUlid('calibration_discrepancy_id')
                ->constrained('quality_calibration_discrepancies')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->primary(
                ['calibration_agreement_id', 'calibration_discrepancy_id'],
                'pk_calibration_agreement_discrepancy',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_calibration_agreement_discrepancies');
        Schema::dropIfExists('quality_calibration_agreement_stances');
        Schema::dropIfExists('quality_calibration_agreements');
    }
};
