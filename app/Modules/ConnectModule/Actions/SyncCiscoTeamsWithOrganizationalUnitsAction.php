<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Actions;

use App\Modules\ConnectModule\Models\ConnectOrganizationalUnitMapping;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use App\Shared\Infrastructure\Cisco\CiscoFinesseClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncCiscoTeamsWithOrganizationalUnitsAction
{
    public function __construct(
        private readonly CiscoFinesseClient $finesseClient,
        private readonly OrganizationalUnitLookupInterface $unitLookup,
    ) {}

    /**
     * Sincroniza equipos Cisco contra connect_organizational_unit_mappings de forma idempotente.
     *
     * No reactiva unidades desactivadas manualmente, no elimina unidades por ausencia en Cisco,
     * y no altera asignaciones organizacionales ni relaciones de supervisión.
     *
     * @return array{total: int, synced: int, unmapped: int, missing_in_source: int, errors: int}
     */
    public function execute(bool $markMissing = false): array
    {
        $ciscoTeams = $this->finesseClient->getTeams();
        $summary = [
            'total' => count($ciscoTeams),
            'synced' => 0,
            'unmapped' => 0,
            'missing_in_source' => 0,
            'errors' => 0,
        ];

        $seenExternalIds = [];
        $now = now();

        foreach ($ciscoTeams as $ciscoTeam) {
            $externalId = isset($ciscoTeam['id']) ? trim((string) $ciscoTeam['id']) : '';
            $externalName = isset($ciscoTeam['name']) ? trim((string) $ciscoTeam['name']) : '';

            if ($externalId === '') {
                $summary['errors']++;

                continue;
            }

            $seenExternalIds[] = $externalId;

            try {
                DB::transaction(function () use ($externalId, $externalName, $now, &$summary): void {
                    $mapping = ConnectOrganizationalUnitMapping::query()
                        ->where('external_source', 'cisco_finesse')
                        ->where('external_team_id', $externalId)
                        ->lockForUpdate()
                        ->first();

                    if ($mapping !== null) {
                        $unitActive = $mapping->organizational_unit_id !== null
                            && $this->unitLookup->existsActive((int) $mapping->organizational_unit_id);

                        $status = $mapping->organizational_unit_id === null
                            ? 'unmapped'
                            : ($unitActive ? 'synced' : 'unit_inactive');

                        $mapping->update([
                            'external_team_name' => $externalName !== '' ? $externalName : $mapping->external_team_name,
                            'last_synced_at' => $now,
                            'sync_status' => $status,
                        ]);

                        if ($status === 'unmapped') {
                            $summary['unmapped']++;
                        } else {
                            $summary['synced']++;
                        }

                        return;
                    }

                    ConnectOrganizationalUnitMapping::query()->create([
                        'organizational_unit_id' => null,
                        'external_source' => 'cisco_finesse',
                        'external_team_id' => $externalId,
                        'external_team_name' => $externalName !== '' ? $externalName : "Cisco Team {$externalId}",
                        'is_active' => true,
                        'last_synced_at' => $now,
                        'sync_status' => 'unmapped',
                    ]);

                    $summary['unmapped']++;
                });
            } catch (\Throwable $e) {
                $summary['errors']++;
                Log::error("Error syncing Cisco team {$externalId}: {$e->getMessage()}");
            }
        }

        if ($markMissing && $seenExternalIds !== []) {
            $affected = ConnectOrganizationalUnitMapping::query()
                ->where('external_source', 'cisco_finesse')
                ->whereNotIn('external_team_id', $seenExternalIds)
                ->where('sync_status', '!=', 'missing_in_source')
                ->update([
                    'sync_status' => 'missing_in_source',
                    'updated_at' => $now,
                ]);

            $summary['missing_in_source'] = (int) $affected;
        }

        return $summary;
    }
}
