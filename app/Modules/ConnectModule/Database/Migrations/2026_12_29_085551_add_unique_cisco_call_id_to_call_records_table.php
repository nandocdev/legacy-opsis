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
        $this->resolveHistoricalDuplicates();

        Schema::table('call_records', function (Blueprint $table): void {
            $table->unique('cisco_call_id', 'call_records_cisco_call_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('call_records', function (Blueprint $table): void {
            $table->dropUnique('call_records_cisco_call_id_unique');
        });
    }

    /**
     * Conserva un registro canónico por cisco_call_id y aísla los duplicados
     * históricos con un sufijo determinista para no perder trazabilidad ni FKs.
     */
    private function resolveHistoricalDuplicates(): void
    {
        $duplicateGroups = DB::table('call_records')
            ->select('cisco_call_id')
            ->groupBy('cisco_call_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('cisco_call_id');

        foreach ($duplicateGroups as $ciscoCallId) {
            $ids = DB::table('call_records')
                ->where('cisco_call_id', $ciscoCallId)
                ->orderByRaw('CASE WHEN sequence_number = 0 THEN 0 ELSE 1 END')
                ->orderBy('id')
                ->pluck('id');

            $ids->shift();

            foreach ($ids as $duplicateId) {
                $suffix = '#dup-'.$duplicateId;
                $candidate = mb_substr((string) $ciscoCallId, 0, max(0, 255 - mb_strlen($suffix))).$suffix;

                $counter = 1;
                while (DB::table('call_records')
                    ->where('cisco_call_id', $candidate)
                    ->where('id', '<>', $duplicateId)
                    ->exists()) {
                    $collisionSuffix = $suffix.'-'.$counter;
                    $candidate = mb_substr((string) $ciscoCallId, 0, max(0, 255 - mb_strlen($collisionSuffix))).$collisionSuffix;
                    $counter++;
                }

                DB::table('call_records')
                    ->where('id', $duplicateId)
                    ->update([
                        'cisco_call_id' => $candidate,
                        'updated_at' => now(),
                    ]);
            }
        }
    }
};
