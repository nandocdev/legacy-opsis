<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Console\Commands;

use App\Modules\PersonnelModule\Actions\TransferEmployeeToTeamAction;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Verifica el invariante team_id == membresía activa.
 *
 * Por defecto es dry-run (informa y sale FAILURE si hay divergencias,
 * útil como guarda en CI). Con --fix repara el caché denormalizado
 * (team_id/parent_id) desde la membresía activa, sin tocar el historial.
 */
final class VerifyTeamMembershipCommand extends Command
{
    protected $signature = 'personnel:verify-team-membership
        {--fix : repara el caché denormalizado desde la membresía activa}
        {--chunk=500 : cantidad de empleados por lote}';

    protected $description = 'Verifica (y opcionalmente repara) que employees.team_id coincida con la membresía activa';

    public function handle(TransferEmployeeToTeamAction $transfer): int
    {
        $fix = (bool) $this->option('fix');
        $chunk = max(1, (int) $this->option('chunk'));

        $this->info($fix ? 'Reconciliando pertenencias...' : 'Verificando pertenencias (dry-run)...');

        $divergences = [];
        $repaired = 0;

        Employee::with('currentTeamMember')->chunkById($chunk, function ($employees) use ($transfer, $fix, &$divergences, &$repaired) {
            foreach ($employees as $employee) {
                $activeTeamId = $employee->currentTeamMember?->team_id;

                if ($employee->team_id === $activeTeamId && $this->parentMatches($employee)) {
                    continue;
                }

                $entry = [
                    'id' => $employee->id,
                    'employee_number' => $employee->employee_number,
                    'team_id' => $employee->team_id,
                    'active_team_id' => $activeTeamId,
                ];

                $divergences[] = $entry;
                Log::warning('Divergencia de pertenencia', $entry);

                if ($fix && $transfer->syncDenormalized($employee)) {
                    $repaired++;
                }
            }
        });

        if (empty($divergences)) {
            $this->info('Sin divergencias: team_id coincide con la membresía activa.');

            return self::SUCCESS;
        }

        $this->table(
            ['id', 'employee_number', 'team_id', 'active_team_id'],
            array_map(fn ($d) => [$d['id'], $d['employee_number'], $d['team_id'] ?? 'null', $d['active_team_id'] ?? 'null'], $divergences)
        );

        if ($fix) {
            $this->info(count($divergences).' divergencia(s) detectadas, '.$repaired.' reparada(s).');

            return $repaired === count($divergences) ? self::SUCCESS : self::FAILURE;
        }

        $this->warn(count($divergences).' divergencia(s) detectadas. Ejecuta con --fix para reparar.');

        return self::FAILURE;
    }

    /**
     * Verifica que parent_id coincida con el supervisor del equipo activo.
     *
     * Sin membresía activa se espera parent_id null (lo own la pertenencia).
     */
    private function parentMatches(Employee $employee): bool
    {
        $activeTeamId = $employee->currentTeamMember?->team_id;

        if ($activeTeamId === null) {
            return $employee->parent_id === null;
        }

        $supervisorUserId = Team::where('id', $activeTeamId)->value('supervisor_id');

        $expected = null;

        if ($supervisorUserId) {
            $supervisorEmployeeId = (int) (Employee::where('user_id', $supervisorUserId)->value('id') ?? 0);

            if ($supervisorEmployeeId && $supervisorEmployeeId !== (int) $employee->id) {
                $expected = $supervisorEmployeeId;
            }
        }

        return ((int) ($employee->parent_id ?? 0)) === ((int) ($expected ?? 0));
    }
}
