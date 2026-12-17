<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_interactions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('source_type', 30);
            $table->foreignId('call_record_id')->nullable()->constrained('call_records')->nullOnDelete();
            $table->foreignUlid('manual_interaction_id')->nullable()->constrained('quality_manual_interactions')->nullOnDelete();
            $table->foreignId('agent_employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('queue_id')->constrained('call_queues')->restrictOnDelete();
            $table->dateTime('call_started_at');
            $table->unsignedInteger('call_duration_seconds')->default(0);
            $table->foreignId('file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->unsignedInteger('clip_duration_seconds')->nullable();
            $table->string('clip_checksum', 64)->nullable();
            $table->string('metadata_source', 10);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['source_type', 'queue_id']);
            $table->index('agent_employee_id');
            $table->index('clip_checksum');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                ALTER TABLE quality_interactions
                ADD CONSTRAINT chk_quality_interactions_source CHECK (
                    (source_type = 'acd' AND call_record_id IS NOT NULL AND manual_interaction_id IS NULL) OR
                    (source_type = 'manual_clip_with_acd' AND call_record_id IS NOT NULL AND manual_interaction_id IS NOT NULL) OR
                    (source_type = 'manual_clip_manual_metadata' AND call_record_id IS NULL AND manual_interaction_id IS NOT NULL)
                )
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_interactions');
    }
};
