<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Console\Commands;

use Database\Seeders\EmployeeOrganizationalAssignmentTransitionSeeder;
use Database\Seeders\OrganizationalUnitTransitionSeeder;
use Database\Seeders\PositionTransitionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NormalizeOrganizationalDataCommand extends Command
{
    protected $signature = 'organization:normalize-data
        {--diagnose : Ejecuta solo diagnóstico sin modificar datos (por defecto)}
        {--apply : Ejecuta la normalización transaccional e idempotente}
        {--verify : Verifica invariantes e integridad resultante}';

    protected $description = 'Diagnostica, normaliza y verifica datos organizacionales en transición sin destruir información existente.';

    public function handle(
        OrganizationalUnitTransitionSeeder $unitSeeder,
        PositionTransitionSeeder $positionSeeder,
        EmployeeOrganizationalAssignmentTransitionSeeder $assignmentSeeder,
    ): int {
        $apply = (bool) $this->option('apply');
        $verify = (bool) $this->option('verify');

        if (! $apply && ! $verify) {
            $this->runDiagnose($unitSeeder, $positionSeeder, $assignmentSeeder);

            return self::SUCCESS;
        }

        if ($apply) {
            $uRes = $unitSeeder->run();
            $pRes = $positionSeeder->run();
            $aRes = $assignmentSeeder->run();

            $this->info("Unidades -> creadas: {$uRes['created']}, conservadas: {$uRes['preserved']}, conflictos: ".count($uRes['conflicts']));
            $this->info("Cargos -> actualizados: {$pRes['updated']}, conservados: {$pRes['preserved']}, pendientes: ".count($pRes['pending']));
            $this->info("Asignaciones -> unidades creadas: {$aRes['created_units']}, supervisores creados: {$aRes['created_supervisors']}, pendientes: ".count($aRes['pending']));
        }

        if ($verify || $apply) {
            return $this->runVerify();
        }

        return self::SUCCESS;
    }

    private function runDiagnose(
        OrganizationalUnitTransitionSeeder $unitSeeder,
        PositionTransitionSeeder $positionSeeder,
        EmployeeOrganizationalAssignmentTransitionSeeder $assignmentSeeder,
    ): void {
        $uDiag = $unitSeeder->diagnose();
        $pDiag = $positionSeeder->diagnose();
        $aDiag = $assignmentSeeder->diagnose();

        $this->table(
            ['Componente', 'Por crear/actualizar', 'Conservados', 'Pendientes/Conflictos'],
            [
                ['Unidades Organizacionales', count($uDiag['create']), $uDiag['preserved'], count($uDiag['conflicts'])],
                ['Cargos (Positions)', count($pDiag['update']), $pDiag['preserved'], count($pDiag['pending'])],
                ['Asignaciones Unidad', count($aDiag['assign_units']), $aDiag['preserved_units'], count($aDiag['pending'])],
                ['Supervisores', count($aDiag['assign_supervisors']), $aDiag['preserved_supervisors'], '—'],
            ]
        );

        foreach ($uDiag['conflicts'] as $c) {
            $this->warn("[Conflicto Unidad] {$c['legacy_table']}#{$c['legacy_id']}: {$c['reason']}");
        }
        foreach ($pDiag['pending'] as $p) {
            $this->warn("[Pendiente Cargo] #{$p['position_id']} ({$p['position_code']}): {$p['reason']}");
        }
        foreach ($aDiag['pending'] as $a) {
            $this->warn("[Pendiente Empleado] #{$a['employee_id']} ({$a['employee_number']}): {$a['reason']}");
        }
    }

    private function runVerify(): int
    {
        $dupAssignments = DB::table('employee_organizational_assignments')
            ->whereNull('valid_until')
            ->selectRaw('employee_id, COUNT(*) AS cnt')
            ->groupBy('employee_id')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        $dupSupervisors = DB::table('employee_supervisors')
            ->whereNull('valid_until')
            ->selectRaw('employee_id, COUNT(*) AS cnt')
            ->groupBy('employee_id')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        $invalidUnits = DB::table('employee_organizational_assignments as a')
            ->leftJoin('organizational_units as u', 'u.id', '=', 'a.organizational_unit_id')
            ->whereNull('a.valid_until')
            ->where(fn ($q) => $q->whereNull('u.id')->orWhereNotNull('u.deleted_at'))
            ->count();

        $this->info("Verificación -> asignaciones duplicadas: {$dupAssignments}, supervisores duplicados: {$dupSupervisors}, unidades inválidas: {$invalidUnits}");

        return ($dupAssignments === 0 && $dupSupervisors === 0 && $invalidUnits === 0)
            ? self::SUCCESS
            : self::FAILURE;
    }
}
