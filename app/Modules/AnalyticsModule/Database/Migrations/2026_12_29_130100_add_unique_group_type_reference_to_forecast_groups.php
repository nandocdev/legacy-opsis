<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->consolidateDuplicateGroups();

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS forecast_groups_group_type_reference_id_unique ON forecast_groups (group_type, reference_id) NULLS NOT DISTINCT');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS forecast_groups_group_type_reference_id_unique');
    }

    private function consolidateDuplicateGroups(): void
    {
        $duplicateKeys = DB::table('forecast_groups')
            ->select('group_type', 'reference_id')
            ->groupBy('group_type', 'reference_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicateKeys as $key) {
            $query = DB::table('forecast_groups')->where('group_type', $key->group_type);
            $query = $key->reference_id === null
                ? $query->whereNull('reference_id')
                : $query->where('reference_id', $key->reference_id);

            $ids = $query->orderBy('created_at')->orderBy('id')->pluck('id');
            $canonicalId = $ids->shift();

            if ($canonicalId === null) {
                continue;
            }

            $maxVersion = (int) (DB::table('forecast_versions')
                ->where('forecast_group_id', $canonicalId)
                ->max('version_number') ?? 0);

            foreach ($ids as $duplicateId) {
                $versions = DB::table('forecast_versions')
                    ->where('forecast_group_id', $duplicateId)
                    ->orderBy('version_number')
                    ->orderBy('id')
                    ->get(['id', 'version_number']);

                foreach ($versions as $version) {
                    $versionExists = DB::table('forecast_versions')
                        ->where('forecast_group_id', $canonicalId)
                        ->where('version_number', $version->version_number)
                        ->exists();

                    if ($versionExists) {
                        $maxVersion++;
                        $newVersionNumber = $maxVersion;
                    } else {
                        $newVersionNumber = (int) $version->version_number;
                        $maxVersion = max($maxVersion, $newVersionNumber);
                    }

                    DB::table('forecast_versions')
                        ->where('id', $version->id)
                        ->update([
                            'forecast_group_id' => $canonicalId,
                            'version_number' => $newVersionNumber,
                        ]);
                }

                DB::table('forecast_groups')->where('id', $duplicateId)->delete();
            }
        }
    }
};
