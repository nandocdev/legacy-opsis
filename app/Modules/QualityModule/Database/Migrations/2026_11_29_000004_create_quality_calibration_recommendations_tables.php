<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_calibration_recommendations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('calibration_session_id')
                ->constrained('quality_calibration_sessions')
                ->cascadeOnDelete();
            $table->foreignUlid('criteria_version_id')
                ->nullable()
                ->constrained('quality_criteria_versions')
                ->restrictOnDelete();
            $table->string('type', 40);
            $table->string('title', 200);
            $table->text('description');
            $table->text('reason')->nullable();
            $table->string('priority', 20)->default('medium');
            $table->string('status', 20)->default('open');
            $table->foreignId('follow_up_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('calibration_session_id');
            $table->index('criteria_version_id');
            $table->index('type');
            $table->index('priority');
            $table->index('status');
            $table->index('follow_up_user_id');
        });

        Schema::create('quality_calibration_recommendation_discrepancies', function (Blueprint $table) {
            $table->foreignUlid('calibration_recommendation_id')
                ->constrained('quality_calibration_recommendations')
                ->cascadeOnDelete();
            $table->foreignUlid('calibration_discrepancy_id')
                ->constrained('quality_calibration_discrepancies')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->primary(
                ['calibration_recommendation_id', 'calibration_discrepancy_id'],
                'pk_calibration_recommendation_discrepancy',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_calibration_recommendation_discrepancies');
        Schema::dropIfExists('quality_calibration_recommendations');
    }
};
