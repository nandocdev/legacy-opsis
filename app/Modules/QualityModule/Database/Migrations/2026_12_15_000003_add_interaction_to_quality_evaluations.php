<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->foreignUlid('interaction_id')->nullable()->after('call_record_id')->constrained('quality_interactions')->nullOnDelete();
            $table->index('interaction_id');
        });

        // Backfill modo A: una Interaction por cada evaluación con call_record_id.
        // PHP loop para compatibilidad SQLite/Postgres (tests + prod).
        DB::table('quality_evaluations')
            ->whereNotNull('call_record_id')
            ->whereNull('interaction_id')
            ->orderBy('id')
            ->chunkById(200, function ($evaluations) {
                foreach ($evaluations as $evaluation) {
                    $existingId = DB::table('quality_interactions')
                        ->where('source_type', 'acd')
                        ->where('call_record_id', $evaluation->call_record_id)
                        ->value('id');

                    if ($existingId === null) {
                        $existingId = (string) Str::ulid();
                        DB::table('quality_interactions')->insert([
                            'id' => $existingId,
                            'source_type' => 'acd',
                            'call_record_id' => $evaluation->call_record_id,
                            'manual_interaction_id' => null,
                            'agent_employee_id' => $evaluation->employee_id,
                            'queue_id' => $evaluation->queue_id,
                            'call_started_at' => $evaluation->dtcall ?? $evaluation->created_at ?? now(),
                            'call_duration_seconds' => 0,
                            'file_id' => null,
                            'clip_duration_seconds' => null,
                            'clip_checksum' => null,
                            'metadata_source' => 'acd',
                            'created_by_user_id' => $evaluation->evaluator_id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    DB::table('quality_evaluations')
                        ->where('id', $evaluation->id)
                        ->update(['interaction_id' => $existingId]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('interaction_id');
        });
    }
};
