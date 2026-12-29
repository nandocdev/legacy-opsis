<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\Models\Team;
use App\Shared\Infrastructure\Cisco\CiscoFinesseClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncTeamsWithCiscoAction
{
    public function __construct(
        protected CiscoFinesseClient $finesseService
    ) {}

    /**
     * Ejecuta la sincronización de equipos.
     *
     * @return int Número de equipos sincronizados.
     *
     * @throws \Exception
     */
    public function execute(): int
    {
        $ciscoTeams = $this->finesseService->getTeams();

        try {
            return DB::transaction(function () use ($ciscoTeams): int {
                $syncedCount = 0;

                foreach ($ciscoTeams as $ciscoData) {
                    $team = Team::where('cisco_team_id', $ciscoData['id'])->lockForUpdate()->first();

                    if ($team !== null) {
                        // No reactivar equipos desactivados administrativamente
                        $team->update(['name' => $ciscoData['name']]);
                    } else {
                        Team::create([
                            'name' => $ciscoData['name'],
                            'is_active' => true,
                            'cisco_team_id' => $ciscoData['id'],
                        ]);
                    }

                    $syncedCount++;
                }

                return $syncedCount;
            });
        } catch (\Throwable $e) {
            Log::error('Error sincronizando equipos con Cisco: '.$e->getMessage());
            throw $e;
        }
    }
}
