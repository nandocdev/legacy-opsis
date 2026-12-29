<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->mergeDuplicateCriteria();

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS quality_red_flag_criteria_criterio_text_unique ON quality_red_flag_criteria (criterio_text)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS quality_red_flag_criteria_criterio_text_unique');
    }

    private function mergeDuplicateCriteria(): void
    {
        $duplicateTexts = DB::table('quality_red_flag_criteria')
            ->select('criterio_text')
            ->groupBy('criterio_text')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('criterio_text');

        foreach ($duplicateTexts as $text) {
            $ids = DB::table('quality_red_flag_criteria')
                ->where('criterio_text', $text)
                ->orderBy('created_at')
                ->orderBy('id')
                ->pluck('id');

            $canonicalId = $ids->shift();

            if ($canonicalId === null) {
                continue;
            }

            foreach ($ids as $duplicateId) {
                $this->deleteConflictingReferences('quality_evaluation_red_flags', 'evaluation_id', $duplicateId, $canonicalId);
                DB::table('quality_evaluation_red_flags')
                    ->where('red_flag_criteria_id', $duplicateId)
                    ->update(['red_flag_criteria_id' => $canonicalId]);

                $this->deleteConflictingReferences('quality_form_red_flags', 'form_version_id', $duplicateId, $canonicalId);
                DB::table('quality_form_red_flags')
                    ->where('red_flag_criteria_id', $duplicateId)
                    ->update(['red_flag_criteria_id' => $canonicalId]);

                $this->deleteConflictingReferences('quality_coaching_session_red_flags', 'coaching_session_id', $duplicateId, $canonicalId);
                DB::table('quality_coaching_session_red_flags')
                    ->where('red_flag_criteria_id', $duplicateId)
                    ->update(['red_flag_criteria_id' => $canonicalId]);

                DB::table('quality_calibration_discrepancies')
                    ->where('red_flag_criteria_id', $duplicateId)
                    ->update(['red_flag_criteria_id' => $canonicalId]);

                DB::table('quality_red_flag_criteria')->where('id', $duplicateId)->delete();
            }
        }
    }

    private function deleteConflictingReferences(string $table, string $ownerColumn, string $duplicateId, string $canonicalId): void
    {
        DB::statement(<<<SQL
            DELETE FROM {$table} dup
            USING {$table} keep
            WHERE dup.red_flag_criteria_id = ?
              AND keep.red_flag_criteria_id = ?
              AND dup.{$ownerColumn} = keep.{$ownerColumn}
        SQL, [$duplicateId, $canonicalId]);
    }
};
