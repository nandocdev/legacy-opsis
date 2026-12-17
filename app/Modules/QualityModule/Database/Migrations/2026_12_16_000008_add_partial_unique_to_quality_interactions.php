<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('quality_interactions')) {
            return;
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS uq_quality_interactions_acd_call ON quality_interactions (call_record_id) WHERE source_type = \'acd\' AND call_record_id IS NOT NULL');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS uq_quality_interactions_manual_checksum ON quality_interactions (clip_checksum) WHERE source_type IN (\'manual_clip_with_acd\', \'manual_clip_manual_metadata\') AND clip_checksum IS NOT NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS uq_quality_interactions_acd_call');
            DB::statement('DROP INDEX IF EXISTS uq_quality_interactions_manual_checksum');
        }
    }
};
