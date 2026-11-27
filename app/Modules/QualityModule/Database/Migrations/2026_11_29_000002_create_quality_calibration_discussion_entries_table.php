<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_calibration_discussion_entries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('calibration_session_id')
                ->constrained('quality_calibration_sessions')
                ->cascadeOnDelete();
            $table->foreignUlid('calibration_discrepancy_id')
                ->nullable()
                ->constrained('quality_calibration_discrepancies')
                ->cascadeOnDelete();
            $table->foreignUlid('calibration_participant_id')
                ->nullable()
                ->constrained('quality_calibration_participants')
                ->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('entry_type', 30);
            $table->text('body');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('calibration_session_id');
            $table->index('calibration_discrepancy_id');
            $table->index('author_id');
            $table->index('entry_type');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_calibration_discussion_entries');
    }
};
