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
        Schema::table('quality_calibration_sessions', function (Blueprint $table) {
            $table->foreignUlid('interaction_id')->nullable()->after('call_record_id')->constrained('quality_interactions')->nullOnDelete();
            $table->index('interaction_id');
        });

        // Backfill: la sesión hereda la Interaction de su evaluación de origen.
        DB::table('quality_calibration_sessions')
            ->whereNull('interaction_id')
            ->orderBy('id')
            ->chunkById(200, function ($sessions) {
                foreach ($sessions as $session) {
                    $interactionId = DB::table('quality_evaluations')
                        ->where('id', $session->source_evaluation_id)
                        ->value('interaction_id');

                    if ($interactionId === null && $session->call_record_id !== null) {
                        $interactionId = DB::table('quality_interactions')
                            ->where('source_type', 'acd')
                            ->where('call_record_id', $session->call_record_id)
                            ->value('id');
                    }

                    if ($interactionId !== null) {
                        DB::table('quality_calibration_sessions')
                            ->where('id', $session->id)
                            ->update(['interaction_id' => $interactionId]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('quality_calibration_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('interaction_id');
        });
    }
};
