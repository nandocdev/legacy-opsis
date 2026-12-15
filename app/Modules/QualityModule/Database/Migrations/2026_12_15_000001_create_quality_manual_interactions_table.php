<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_manual_interactions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('file_id')->constrained('files')->restrictOnDelete();
            $table->string('source_file_path');
            $table->string('source_time_range', 50)->nullable();
            $table->unsignedInteger('clip_duration_seconds');
            $table->string('clip_checksum', 64);
            $table->foreignId('agent_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('queue_id')->nullable()->constrained('call_queues')->nullOnDelete();
            $table->dateTime('call_started_at')->nullable();
            $table->unsignedInteger('call_duration_seconds')->nullable();
            $table->foreignId('extracted_by_user_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('extracted_at');
            $table->text('notes')->nullable();
            $table->string('data_classification', 20)->default('internal');
            $table->date('retention_until')->nullable();
            $table->string('consent_reference', 100)->nullable();
            $table->timestamps();

            $table->unique('clip_checksum', 'uq_quality_manual_clip_checksum');
            $table->index('extracted_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_manual_interactions');
    }
};
