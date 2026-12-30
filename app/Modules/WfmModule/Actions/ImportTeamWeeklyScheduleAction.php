<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Actions;

use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\OrganizationalUnitResponsibility;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Models\TeamMember;
use App\Modules\WfmModule\DTOs\ImportWeeklyScheduleResultDTO;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Modules\WfmModule\Models\WeeklyTeamAssignment;
use App\Modules\WfmModule\Services\WfmOrganizationalScopeService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ImportTeamWeeklyScheduleAction
{
    /**
     * Resuelve el código de unidad organizacional por identificador de colaborador.
     *
     * Fuente: adscripción organizacional vigente (employee_organizational_assignments).
     * Usado por la previsualización para autocompletar Centro/Unidad según el username.
     *
     * @param  array<int, string>  $usernames
     * @return array<string, string> mapa identificador normalizado → código de unidad
     */
    public function resolveUnitCodesForUsernames(array $usernames): array
    {
        $targets = array_values(array_unique(array_filter(
            array_map(fn ($u) => mb_strtolower(trim((string) $u)), $usernames)
        )));

        if ($targets === []) {
            return [];
        }

        $employees = Employee::whereIn(DB::raw('LOWER(username)'), $targets)
            ->orWhereIn(DB::raw('LOWER(email)'), $targets)
            ->orWhere(function ($query) use ($targets) {
                foreach (array_slice($targets, 0, 200) as $target) {
                    $query->orWhere('email', 'like', $target.'@%');
                }
            })
            ->with('currentOrganizationalAssignment')
            ->get();

        $unitIds = $employees
            ->map(fn ($emp) => $emp->currentOrganizationalAssignment?->organizational_unit_id)
            ->filter()
            ->unique()
            ->values();

        $codes = $unitIds->isNotEmpty()
            ? OrganizationalUnit::whereIn('id', $unitIds)->pluck('code', 'id')
            : collect();

        $map = [];
        foreach ($employees as $emp) {
            $code = $codes[$emp->currentOrganizationalAssignment?->organizational_unit_id] ?? null;

            if ($code === null) {
                continue;
            }

            foreach ([
                mb_strtolower($emp->username ?? ''),
                mb_strtolower($emp->email ?? ''),
                mb_strtolower(explode('@', $emp->email ?? '')[0]),
            ] as $key) {
                if ($key !== '' && ! isset($map[$key])) {
                    $map[$key] = $code;
                }
            }
        }

        return $map;
    }

    public function execute(int $weekId, int $teamId, array $days, array $importedData): ImportWeeklyScheduleResultDTO
    {
        if (Auth::check()) {
            Gate::authorize('schedules.manage');
        }

        $allowedEmployeeIds = null;
        if (Auth::check()) {
            $user = Auth::user();
            $scopeService = app(WfmOrganizationalScopeService::class);
            $context = $scopeService->resolveContext((int) $user->id, 'schedules.manage');
            if (! $context->allowsAll()) {
                $allowedEmployeeIds = $scopeService->resolveVisibleEmployeeIds((int) $user->id, $user->employee?->id, 'schedules.manage');
            }
        }

        $created = 0;
        $updated = 0;
        $skipped = [];
        $matchedEmployeeIds = [];

        DB::transaction(function () use ($weekId, $days, $importedData, $allowedEmployeeIds, &$created, &$updated, &$skipped, &$matchedEmployeeIds) {
            $usernames = array_map('strtolower', array_column($importedData, 'usuario'));

            $employees = Employee::whereIn(DB::raw('LOWER(username)'), $usernames)
                ->orWhereIn(DB::raw('LOWER(email)'), $usernames)
                ->with('currentOrganizationalAssignment')
                ->get();

            $allSchedules = Schedule::where('is_active', true)->get();
            $schedulesByTime = $allSchedules->keyBy(fn ($s) => Carbon::parse($s->start_time)->format('H:i'));
            $schedulesByName = $allSchedules->keyBy(fn ($s) => strtolower($s->name));
            $fallbackSchedule = $allSchedules->first();

            // Mapa de unidades organizacionales activas: code/name/acronym → id (case-insensitive).
            $unitsByKey = [];
            OrganizationalUnit::where('is_active', true)
                ->select('id', 'code', 'name', 'acronym')
                ->eachById(function ($unit) use (&$unitsByKey) {
                    foreach ([$unit->code, $unit->name, $unit->acronym] as $alias) {
                        if ($alias !== null && trim((string) $alias) !== '') {
                            $unitsByKey[mb_strtolower(trim((string) $alias))] = (int) $unit->id;
                        }
                    }
                });

            $matchedCount = 0;
            $affectedTeams = [];
            $affectedUnits = [];
            $processedEmployees = [];

            foreach ($importedData as $row) {
                $employee = $employees->first(function ($emp) use ($row) {
                    $target = strtolower(trim($row['usuario'] ?? ''));

                    return strtolower($emp->username ?? '') === $target ||
                        strtolower(explode('@', $emp->email ?? '')[0]) === $target;
                });

                if (! $employee) {
                    $skipped[] = [
                        'usuario' => (string) ($row['usuario'] ?? ''),
                        'motivo' => 'No existe un colaborador con ese usuario o correo.',
                    ];

                    continue;
                }

                if ($allowedEmployeeIds !== null && ! in_array((int) $employee->id, $allowedEmployeeIds, true)) {
                    $skipped[] = [
                        'usuario' => (string) ($row['usuario'] ?? ''),
                        'motivo' => 'Fuera de su alcance organizacional visible.',
                    ];

                    continue;
                }

                $matchedCount++;
                $matchedEmployeeIds[] = (int) $employee->id;

                $employeeTeamId = TeamMember::where('employee_id', $employee->id)
                    ->where('is_active', true)
                    ->value('team_id') ?? $employee->team_id;

                // 1) Unidad desde columna centro del CSV; 2) adscripción vigente; 3) null.
                $centroLabel = trim((string) ($row['centro'] ?? ''));
                $unitId = $centroLabel !== '' ? ($unitsByKey[mb_strtolower($centroLabel)] ?? null) : null;
                if ($unitId === null) {
                    $unitId = $employee->currentOrganizationalAssignment?->organizational_unit_id
                        ?? EmployeeOrganizationalAssignment::where('employee_id', $employee->id)
                            ->whereNull('valid_until')
                            ->value('organizational_unit_id');
                    $unitId = $unitId !== null ? (int) $unitId : null;
                }

                if ($employeeTeamId) {
                    $affectedTeams[$employeeTeamId] = [
                        'schedule_id' => null,
                        'row' => $row,
                    ];
                }

                if ($unitId) {
                    $affectedUnits[$unitId] = [
                        'schedule_id' => null,
                        'row' => $row,
                        'team_id' => $employeeTeamId,
                    ];
                }

                foreach ($days as $dayNum) {
                    $assignment = WeeklyScheduleAssignment::firstOrNew([
                        'weekly_schedule_id' => $weekId,
                        'employee_id' => $employee->id,
                        'day_of_week' => (int) $dayNum,
                    ]);

                    $assignment->start_time = $row['entrada'] ?: null;
                    $assignment->end_time = $row['salida'] ?: null;
                    $assignment->lunch_start_time = $row['ini_almuerzo'] ?: null;
                    $assignment->lunch_end_time = $row['fin_almuerzo'] ?: null;
                    $assignment->break_start_time = $row['ini_descanso'] ?: null;
                    $assignment->break_end_time = $row['fin_descanso'] ?: null;

                    $scheduleId = null;
                    if ($row['entrada']) {
                        try {
                            $entradaFormateada = Carbon::parse($row['entrada'])->format('H:i');
                            $scheduleId = $schedulesByTime->get($entradaFormateada)?->id;
                        } catch (\Exception $e) {
                        }
                    }

                    if (! $scheduleId && ($row['jornada'] ?? null)) {
                        $scheduleId = $schedulesByName->get(strtolower($row['jornada']))?->id;
                    }

                    if (! $scheduleId) {
                        $scheduleId = $fallbackSchedule?->id;
                    }

                    $assignment->schedule_id = $scheduleId;

                    if ($employeeTeamId && ! ($affectedTeams[$employeeTeamId]['schedule_id'] ?? null)) {
                        $affectedTeams[$employeeTeamId]['schedule_id'] = $scheduleId;
                    }

                    if ($unitId && ! ($affectedUnits[$unitId]['schedule_id'] ?? null)) {
                        $affectedUnits[$unitId]['schedule_id'] = $scheduleId;
                    }

                    $assignment->save();

                    if ($assignment->wasRecentlyCreated) {
                        $created++;
                    } else {
                        $updated++;
                    }

                    $processedEmployees[$employee->id.'-'.$dayNum] = true;
                }
            }

            // Líderes legacy por equipo (supervisor + coordinadores) — compatibilidad.
            $teamLeaders = [];
            $affectedTeamIds = array_keys($affectedTeams);
            if (! empty($affectedTeamIds)) {
                $teams = DB::table('teams')->whereIn('id', $affectedTeamIds)->select('id', 'supervisor_id')->get();
                foreach ($teams as $t) {
                    $leaders = [];
                    if ($t->supervisor_id) {
                        $supervisorEmployeeId = DB::table('employees')
                            ->where('user_id', $t->supervisor_id)
                            ->value('id');

                        if ($supervisorEmployeeId) {
                            $leaders[] = $supervisorEmployeeId;
                        }
                    }

                    $coordinators = DB::table('employees')
                        ->join('positions', 'employees.position_id', '=', 'positions.id')
                        ->where('employees.team_id', $t->id)
                        ->where(function ($query) {
                            $query->whereIn('employees.id', function ($sub) {
                                $sub->select('supervisor_employee_id')->from('employee_supervisors')->whereNull('valid_until');
                            })
                                ->orWhere('positions.name', 'Operador Asist. Serv. Aseg. II');
                        })
                        ->pluck('employees.id')
                        ->toArray();

                    $teamLeaders[$t->id] = array_unique(array_merge($leaders, $coordinators));
                }
            }

            // Responsables vigentes por unidad organizacional (fuente organizacional).
            $unitLeaders = [];
            $affectedUnitIds = array_keys($affectedUnits);
            if (! empty($affectedUnitIds)) {
                $responsibles = OrganizationalUnitResponsibility::whereIn('organizational_unit_id', $affectedUnitIds)
                    ->activeAt()
                    ->pluck('employee_id', 'organizational_unit_id');

                foreach ($affectedUnitIds as $uid) {
                    $unitLeaders[$uid] = isset($responsibles[$uid]) ? [(int) $responsibles[$uid]] : [];
                }
            }

            // Escritura grupal organizacional (nueva fuente de verdad grupal).
            foreach ($affectedUnits as $unitId => $data) {
                foreach ($days as $dayNum) {
                    // La restricción única es (weekly_schedule_id, team_id, day_of_week),
                    // así que se busca por team_id cuando existe para evitar violarla.
                    $lookup = [
                        'weekly_schedule_id' => $weekId,
                        'day_of_week' => (int) $dayNum,
                    ];
                    if (! empty($data['team_id'])) {
                        $lookup['team_id'] = $data['team_id'];
                    } else {
                        $lookup['organizational_unit_id'] = $unitId;
                    }
                    $teamAssignment = WeeklyTeamAssignment::firstOrNew($lookup);

                    $entrada = $data['row']['entrada'] ?: null;

                    $teamAssignment->organizational_unit_id = $unitId;
                    $teamAssignment->team_id = $data['team_id'] ?? $teamAssignment->team_id;
                    $teamAssignment->schedule_id = $data['schedule_id'];
                    $teamAssignment->start_time = $entrada;
                    $teamAssignment->end_time = $entrada ? Carbon::parse($entrada)->addHours(9)->format('H:i') : null;
                    $teamAssignment->lunch_start_time = $data['row']['ini_almuerzo'] ?: null;
                    $teamAssignment->lunch_end_time = $data['row']['fin_almuerzo'] ?: null;
                    $teamAssignment->break_start_time = $data['row']['ini_descanso'] ?: null;
                    $teamAssignment->break_end_time = $data['row']['fin_descanso'] ?: null;
                    $teamAssignment->save();

                    foreach ($unitLeaders[$unitId] ?? [] as $leaderId) {
                        $leaderKey = $leaderId.'-'.$dayNum;
                        if (! isset($processedEmployees[$leaderKey])) {
                            $leaderAssignment = WeeklyScheduleAssignment::firstOrNew([
                                'weekly_schedule_id' => $weekId,
                                'employee_id' => $leaderId,
                                'day_of_week' => (int) $dayNum,
                            ]);

                            $leaderAssignment->schedule_id = $data['schedule_id'];
                            $leaderAssignment->start_time = $entrada;
                            $leaderAssignment->end_time = $entrada ? Carbon::parse($entrada)->addHours(9)->format('H:i') : null;
                            $leaderAssignment->lunch_start_time = $data['row']['ini_almuerzo'] ?: null;
                            $leaderAssignment->lunch_end_time = $data['row']['fin_almuerzo'] ?: null;
                            $leaderAssignment->break_start_time = $data['row']['ini_descanso'] ?: null;
                            $leaderAssignment->break_end_time = $data['row']['fin_descanso'] ?: null;
                            $leaderAssignment->save();

                            $processedEmployees[$leaderKey] = true;
                        }
                    }
                }
            }

            // Escritura grupal legacy (compatibilidad operativa/Cisco).
            foreach ($affectedTeams as $tId => $data) {
                // Si la unidad ya cubrió este equipo/día, no duplicar: enlazar team_id en la fila organizacional.
                $coveredByUnit = false;
                foreach ($affectedUnits as $unitId => $unitData) {
                    if (($unitData['team_id'] ?? null) == $tId) {
                        $coveredByUnit = true;
                        break;
                    }
                }
                if ($coveredByUnit) {
                    continue;
                }

                foreach ($days as $dayNum) {
                    $teamAssignment = WeeklyTeamAssignment::firstOrNew([
                        'weekly_schedule_id' => $weekId,
                        'team_id' => $tId,
                        'day_of_week' => (int) $dayNum,
                    ]);

                    $entrada = $data['row']['entrada'] ?: null;

                    $teamAssignment->schedule_id = $data['schedule_id'];
                    $teamAssignment->start_time = $entrada;
                    $teamAssignment->end_time = $entrada ? Carbon::parse($entrada)->addHours(9)->format('H:i') : null;
                    $teamAssignment->lunch_start_time = $data['row']['ini_almuerzo'] ?: null;
                    $teamAssignment->lunch_end_time = $data['row']['fin_almuerzo'] ?: null;
                    $teamAssignment->break_start_time = $data['row']['ini_descanso'] ?: null;
                    $teamAssignment->break_end_time = $data['row']['fin_descanso'] ?: null;
                    $teamAssignment->save();

                    foreach ($teamLeaders[$tId] ?? [] as $leaderId) {
                        $leaderKey = $leaderId.'-'.$dayNum;
                        if (! isset($processedEmployees[$leaderKey])) {
                            $leaderAssignment = WeeklyScheduleAssignment::firstOrNew([
                                'weekly_schedule_id' => $weekId,
                                'employee_id' => $leaderId,
                                'day_of_week' => (int) $dayNum,
                            ]);

                            $leaderAssignment->schedule_id = $data['schedule_id'];
                            $leaderAssignment->start_time = $entrada;
                            $leaderAssignment->end_time = $entrada ? Carbon::parse($entrada)->addHours(9)->format('H:i') : null;
                            $leaderAssignment->lunch_start_time = $data['row']['ini_almuerzo'] ?: null;
                            $leaderAssignment->lunch_end_time = $data['row']['fin_almuerzo'] ?: null;
                            $leaderAssignment->break_start_time = $data['row']['ini_descanso'] ?: null;
                            $leaderAssignment->break_end_time = $data['row']['fin_descanso'] ?: null;
                            $leaderAssignment->save();

                            $processedEmployees[$leaderKey] = true;
                        }
                    }
                }
            }

            if ($matchedCount === 0) {
                throw new \Exception('No se encontraron empleados coincidentes en la base de datos para los usuarios provistos.');
            }
        });

        // Verificación posterior: releer lo efectivamente persistido (no lo previsualizado).
        $matchedEmployeeIds = array_values(array_unique($matchedEmployeeIds));
        $verifiedAssignments = WeeklyScheduleAssignment::withoutGlobalScopes()
            ->where('weekly_schedule_id', $weekId)
            ->whereIn('employee_id', $matchedEmployeeIds === [] ? [0] : $matchedEmployeeIds)
            ->whereIn('day_of_week', array_map('intval', $days))
            ->count();
        $verifiedEmployees = WeeklyScheduleAssignment::withoutGlobalScopes()
            ->where('weekly_schedule_id', $weekId)
            ->whereIn('employee_id', $matchedEmployeeIds === [] ? [0] : $matchedEmployeeIds)
            ->whereIn('day_of_week', array_map('intval', $days))
            ->distinct('employee_id')
            ->count('employee_id');

        return new ImportWeeklyScheduleResultDTO(
            weekId: $weekId,
            days: array_map('intval', $days),
            created: $created,
            updated: $updated,
            skipped: $skipped,
            employeeIds: $matchedEmployeeIds,
            verifiedAssignments: (int) $verifiedAssignments,
            verifiedEmployees: (int) $verifiedEmployees,
        );
    }
}
