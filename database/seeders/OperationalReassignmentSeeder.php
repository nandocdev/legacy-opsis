<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\CoreModule\Actions\GrantOrganizationalScopeAction;
use App\Modules\CoreModule\DTOs\GrantOrganizationalScopeDTO;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\PersonnelModule\Actions\AssignEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\TransferEmployeeAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmployeeSupervisor;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OperationalReassignmentSeeder extends Seeder
{
    public function run(): void
    {
        $today = now()->toDateString();
        $transferAction = app(TransferEmployeeAction::class);
        $supervisorAction = app(AssignEmployeeSupervisorAction::class);
        $grantScopeAction = app(GrantOrganizationalScopeAction::class);

        $unitsByCode = OrganizationalUnit::query()
            ->whereIn('code', ['DEP-001', 'DEP-003', 'COOR-001', 'COOR-002', 'COOR-003', 'COOR-004', 'COOR-005', 'COOR-006'])
            ->pluck('id', 'code')
            ->all();

        $jefes = [
            'Antonia Tejada' => ['first' => 'Antonia', 'last' => 'Tejada', 'unit' => 'DEP-001'],
            'Karl Hubner' => ['first' => 'Karl', 'last' => 'Hubner', 'unit' => 'DEP-003'],
        ];

        $jefeEmployees = [];
        foreach ($jefes as $label => $cfg) {
            $emp = $this->findByName($cfg['first'], $cfg['last']);
            if ($emp !== null && isset($unitsByCode[$cfg['unit']])) {
                $jefeEmployees[$label] = $emp;
                $unitId = (int) $unitsByCode[$cfg['unit']];

                $transferAction->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
                    'employee_id' => $emp->id,
                    'organizational_unit_id' => $unitId,
                    'valid_from' => $today,
                    'reason' => 'Reasignación operativa de jefatura',
                ]));

                $this->ensureScope($grantScopeAction, $emp->user_id, $unitId, true, $today, 'Scope jefatura departamento');
            }
        }

        $supervisorsConfig = [
            'Daira Reina' => ['first' => 'Daira', 'last' => 'Reina', 'unit' => 'COOR-001', 'jefe' => 'Antonia Tejada'],
            'Yaremi Rahman' => ['first' => 'Yaremi', 'last' => 'Rahman', 'unit' => 'COOR-002', 'jefe' => 'Antonia Tejada'],
            'Dixiana Guerrero' => ['first' => 'Dixiana', 'last' => 'Guerrero', 'unit' => 'COOR-003', 'jefe' => 'Antonia Tejada'],
            'Daniel Fuentes' => ['first' => 'Daniel', 'last' => 'Fuentes', 'unit' => 'COOR-004', 'jefe' => 'Karl Hubner'],
            'Lorena Cortes' => ['first' => 'Lorena', 'last' => 'Cortes', 'unit' => 'COOR-005', 'jefe' => 'Karl Hubner'],
            'Lorena Guevara' => ['first' => 'Lorena', 'last' => 'Guevara', 'unit' => 'COOR-006', 'jefe' => 'Karl Hubner'],
        ];

        $supervisorEmployees = [];
        foreach ($supervisorsConfig as $label => $cfg) {
            $emp = $this->findByName($cfg['first'], $cfg['last']);
            if ($emp === null || ! isset($unitsByCode[$cfg['unit']])) {
                continue;
            }

            $supervisorEmployees[$label] = $emp;
            $unitId = (int) $unitsByCode[$cfg['unit']];

            $transferAction->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
                'employee_id' => $emp->id,
                'organizational_unit_id' => $unitId,
                'valid_from' => $today,
                'reason' => 'Reasignación operativa de coordinación',
            ]));

            if (isset($jefeEmployees[$cfg['jefe']])) {
                $supervisorAction->execute(AssignEmployeeSupervisorDTO::fromArray([
                    'employee_id' => $emp->id,
                    'supervisor_employee_id' => $jefeEmployees[$cfg['jefe']]->id,
                    'valid_from' => $today,
                ]));
            }

            $this->ensureScope($grantScopeAction, $emp->user_id, $unitId, false, $today, 'Scope coordinación operativa');
        }

        $weekStart = now()->startOfWeek();
        $weekEnd = $weekStart->copy()->endOfWeek();
        $weeklySchedule = WeeklySchedule::query()->firstOrCreate(
            ['week_start_date' => $weekStart->toDateString()],
            [
                'week_end_date' => $weekEnd->toDateString(),
                'status' => 'published',
                'published_at' => now(),
            ]
        );

        $schedulesByStart = [
            '06:00' => Schedule::query()->where('name', '06001400')->first(),
            '09:00' => Schedule::query()->where('name', '09001700')->first(),
        ];

        $stats = [
            'processed' => 0,
            'reassigned_unit' => 0,
            'reassigned_supervisor' => 0,
            'not_found' => [],
        ];

        foreach ($this->rows() as $row) {
            $employee = $this->findOperator($row['username'], $row['code']);
            if ($employee === null) {
                $stats['not_found'][] = "{$row['code']} ({$row['username']})";

                continue;
            }

            $stats['processed']++;
            $supName = $row['supervisor'];
            $supCfg = $supervisorsConfig[$supName] ?? null;
            $unitId = $supCfg !== null ? ($unitsByCode[$supCfg['unit']] ?? null) : null;

            DB::transaction(function () use ($employee, $row, $unitId, $supervisorEmployees, $supName, $today, $transferAction, $supervisorAction, $weeklySchedule, $schedulesByStart, &$stats): void {
                if ($unitId !== null) {
                    $currentUnit = $employee->currentOrganizationalAssignment()->value('organizational_unit_id');
                    if ((int) $currentUnit !== (int) $unitId) {
                        $transferAction->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
                            'employee_id' => $employee->id,
                            'organizational_unit_id' => (int) $unitId,
                            'valid_from' => $today,
                            'reason' => "Reasignación operativa ({$row['channel']})",
                        ]));
                        $stats['reassigned_unit']++;
                    }
                }

                if (isset($supervisorEmployees[$supName])) {
                    $supId = $supervisorEmployees[$supName]->id;
                    $currentSup = EmployeeSupervisor::query()
                        ->where('employee_id', $employee->id)
                        ->whereNull('valid_until')
                        ->value('supervisor_employee_id');
                    if ((int) $currentSup !== (int) $supId) {
                        $supervisorAction->execute(AssignEmployeeSupervisorDTO::fromArray([
                            'employee_id' => $employee->id,
                            'supervisor_employee_id' => $supId,
                            'valid_from' => $today,
                        ]));
                        $stats['reassigned_supervisor']++;
                    }
                }

                $meta = is_array($employee->metadata) ? $employee->metadata : [];
                $meta['operational_profile'] = [
                    'channel' => $row['channel'],
                    'shift_type' => $row['shift_type'],
                    'shift_start' => $row['shift_start'],
                    'lunch_start' => $row['lunch_start'],
                    'break_start' => $row['break_start'],
                    'operational_status' => $row['status'],
                ];
                $employee->update(['metadata' => $meta]);

                $schedule = $schedulesByStart[$row['shift_start']] ?? null;
                $startTime = Carbon::createFromFormat('H:i', $row['shift_start']);
                $endTime = $startTime->copy()->addHours(8);
                $lunchStart = Carbon::createFromFormat('H:i', $row['lunch_start']);
                $lunchEnd = $lunchStart->copy()->addMinutes(45);
                $breakStart = Carbon::createFromFormat('H:i', $row['break_start']);
                $breakEnd = $breakStart->copy()->addMinutes(15);

                for ($day = 1; $day <= 5; $day++) {
                    WeeklyScheduleAssignment::query()->updateOrCreate(
                        [
                            'weekly_schedule_id' => $weeklySchedule->id,
                            'employee_id' => $employee->id,
                            'day_of_week' => $day,
                        ],
                        [
                            'schedule_id' => $schedule?->id,
                            'start_time' => $startTime->format('H:i:s'),
                            'end_time' => $endTime->format('H:i:s'),
                            'lunch_start_time' => $lunchStart->format('H:i:s'),
                            'lunch_end_time' => $lunchEnd->format('H:i:s'),
                            'break_start_time' => $breakStart->format('H:i:s'),
                            'break_end_time' => $breakEnd->format('H:i:s'),
                        ]
                    );
                }
            });
        }

        if ($this->command) {
            $this->command->info(sprintf(
                'OperationalReassignmentSeeder: procesados=%d, reasignados_unidad=%d, reasignados_supervisor=%d, no_encontrados=%d',
                $stats['processed'],
                $stats['reassigned_unit'],
                $stats['reassigned_supervisor'],
                count($stats['not_found'])
            ));
            if ($stats['not_found'] !== []) {
                $this->command->warn('No encontrados: '.implode(', ', $stats['not_found']));
            }
        }
    }

    private function findByName(string $first, string $last): ?Employee
    {
        return Employee::query()
            ->where('first_name', 'ilike', "%{$first}%")
            ->where('last_name', 'ilike', "%{$last}%")
            ->first();
    }

    private function findOperator(string $username, string $code): ?Employee
    {
        $byUser = Employee::query()
            ->whereHas('user', fn ($q) => $q->whereRaw('LOWER(username) = ?', [mb_strtolower($username)]))
            ->first();

        if ($byUser !== null) {
            return $byUser;
        }

        return Employee::query()
            ->whereRaw('LOWER(username) = ?', [mb_strtolower($username)])
            ->orWhere('employee_number', $code)
            ->first();
    }

    private function ensureScope(
        GrantOrganizationalScopeAction $action,
        ?int $userId,
        int $unitId,
        bool $includeDescendants,
        string $validFrom,
        string $reason,
    ): void {
        if ($userId === null) {
            return;
        }

        $exists = UserOrganizationalScope::query()
            ->where('user_id', $userId)
            ->where('organizational_unit_id', $unitId)
            ->whereNull('revoked_at')
            ->exists();

        if (! $exists) {
            $action->execute(new GrantOrganizationalScopeDTO(
                userId: $userId,
                organizationalUnitId: $unitId,
                includeDescendants: $includeDescendants,
                validFrom: $validFrom,
                reason: $reason,
            ));
        }
    }

    /**
     * @return list<array{code: string, name: string, username: string, channel: string, shift_type: string, shift_start: string, lunch_start: string, break_start: string, status: string, supervisor: string, jefe: string}>
     */
    private function rows(): array
    {
        return [
            ['code' => 'OP-045', 'name' => 'Batista, Danitza', 'username' => 'danitbatista', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:00', 'break_start' => '07:20', 'status' => 'Activo', 'supervisor' => 'Daira Reina', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-015', 'name' => 'Lasso, Genesis', 'username' => 'gelasso', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:00', 'break_start' => '07:00', 'status' => 'Activo', 'supervisor' => 'Daira Reina', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-042', 'name' => 'Moreno, Genesis', 'username' => 'genemoreno', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:00', 'break_start' => '07:20', 'status' => 'Activo', 'supervisor' => 'Daira Reina', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-013', 'name' => 'Durango, Katherina', 'username' => 'kdurango', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:00', 'break_start' => '07:00', 'status' => 'Activo', 'supervisor' => 'Daira Reina', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-014', 'name' => 'Isaza, Lizbeth', 'username' => 'lizisaza', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:00', 'break_start' => '07:00', 'status' => 'Activo', 'supervisor' => 'Daira Reina', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-010', 'name' => 'Jaramillo, Melissa', 'username' => 'meljaramillo', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:00', 'break_start' => '07:00', 'status' => 'Activo', 'supervisor' => 'Daira Reina', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-044', 'name' => 'Gonzalez, Norelvys', 'username' => 'noregonzalez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:00', 'break_start' => '07:20', 'status' => 'Activo', 'supervisor' => 'Daira Reina', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-041', 'name' => 'Santamaria, Rosilene', 'username' => 'rossantamaria', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:00', 'break_start' => '07:00', 'status' => 'Activo', 'supervisor' => 'Daira Reina', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-012', 'name' => 'De la Cruz, Veronica', 'username' => 'vedelacruz', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:00', 'break_start' => '07:00', 'status' => 'Activo', 'supervisor' => 'Daira Reina', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-008', 'name' => 'González, Yamilka', 'username' => 'yamilgonzalez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:00', 'break_start' => '07:00', 'status' => 'Activo', 'supervisor' => 'Daira Reina', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-011', 'name' => 'Etienne, Yvette', 'username' => 'yetienne', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:00', 'break_start' => '07:00', 'status' => 'Activo', 'supervisor' => 'Daira Reina', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-001', 'name' => 'Rodriguez, Celideth', 'username' => 'celirodriguez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '07:20', 'status' => 'Activo', 'supervisor' => 'Daniel Fuentes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-003', 'name' => 'Ballis, Jenifer', 'username' => 'jballis', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '07:20', 'status' => 'Activo', 'supervisor' => 'Daniel Fuentes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-002', 'name' => 'Brugiatti, Julio', 'username' => 'jbrugiatti', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '07:20', 'status' => 'Activo', 'supervisor' => 'Daniel Fuentes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-004', 'name' => 'Reyes, Melisa', 'username' => 'mereyes', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '07:20', 'status' => 'Activo', 'supervisor' => 'Daniel Fuentes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-037', 'name' => 'Sanchez, Gisselle', 'username' => 'gisssanchez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '07:40', 'status' => 'Activo', 'supervisor' => 'Daniel Fuentes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-038', 'name' => 'Rodriguez, Gonzalo', 'username' => 'gorodriguez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '07:40', 'status' => 'Activo', 'supervisor' => 'Daniel Fuentes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-006', 'name' => 'González, Jinneth', 'username' => 'Jingonzalez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '07:40', 'status' => 'Activo', 'supervisor' => 'Daniel Fuentes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-036', 'name' => 'Juárez, Lilia', 'username' => 'lijuarez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '07:40', 'status' => 'Vacaciones', 'supervisor' => 'Daniel Fuentes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-005', 'name' => 'Olivares, Sindy', 'username' => 'siolivares', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '07:40', 'status' => 'Activo', 'supervisor' => 'Daniel Fuentes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-007', 'name' => 'Vallejos, Yamileth', 'username' => 'Yavallejos', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '07:40', 'status' => 'Activo', 'supervisor' => 'Daniel Fuentes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-035', 'name' => 'Rodriguez, Yulayquis', 'username' => 'Yulrodriguez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '07:40', 'status' => 'Activo', 'supervisor' => 'Daniel Fuentes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-040', 'name' => 'Sandoval, Enrique', 'username' => 'ensandoval', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:00', 'status' => 'Activo', 'supervisor' => 'Lorena Cortes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-059', 'name' => 'Phillips, Ernesto', 'username' => 'erphillips', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:00', 'status' => 'Activo', 'supervisor' => 'Lorena Cortes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-043', 'name' => 'Chanis, Gloria', 'username' => 'glchanis', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:00', 'status' => 'Activo', 'supervisor' => 'Lorena Cortes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-039', 'name' => 'Gomez, Ingrid', 'username' => 'inggomez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:00', 'status' => 'Activo', 'supervisor' => 'Lorena Cortes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-048', 'name' => 'Nuñez, Ivonne', 'username' => 'ivnunez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:20', 'status' => 'Activo', 'supervisor' => 'Lorena Cortes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-016', 'name' => 'Dominguez, Karol', 'username' => 'kdominguez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:00', 'status' => 'Activo', 'supervisor' => 'Lorena Cortes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-046', 'name' => 'Quijada, Luis', 'username' => 'luiquijada', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:00', 'status' => 'Activo', 'supervisor' => 'Lorena Cortes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-047', 'name' => 'Rodríguez, Sara', 'username' => 'sarrodriguez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:00', 'status' => 'Activo', 'supervisor' => 'Lorena Cortes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-049', 'name' => 'Renteria, Amalia', 'username' => 'arenteria', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:20', 'status' => 'Activo', 'supervisor' => 'Lorena Cortes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-051', 'name' => 'Gonzalez, Gira', 'username' => 'girgonzalez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:20', 'status' => 'Activo', 'supervisor' => 'Lorena Cortes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-052', 'name' => 'Martínez, Melva', 'username' => 'Melmartinez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:20', 'status' => 'Activo', 'supervisor' => 'Lorena Cortes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-050', 'name' => 'Noval, Marlene', 'username' => 'mnoval', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:20', 'status' => 'Activo', 'supervisor' => 'Lorena Cortes', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-018', 'name' => 'Collado, Carlos', 'username' => 'cacollado', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '12:30', 'break_start' => '08:20', 'status' => 'Activo', 'supervisor' => 'Yaremi Rahman', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-023', 'name' => 'Villaverde, Cecibel', 'username' => 'Cvillaverde', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '12:30', 'break_start' => '08:40', 'status' => 'Activo', 'supervisor' => 'Yaremi Rahman', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-027', 'name' => 'Molino, David', 'username' => 'dmolino', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '12:30', 'break_start' => '08:40', 'status' => 'Activo', 'supervisor' => 'Yaremi Rahman', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-026', 'name' => 'Hernández, Esther', 'username' => 'Eshernandez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '12:30', 'break_start' => '08:40', 'status' => 'Activo', 'supervisor' => 'Yaremi Rahman', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-020', 'name' => 'Pile, Joany', 'username' => 'Jpile', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '12:30', 'break_start' => '08:40', 'status' => 'Activo', 'supervisor' => 'Yaremi Rahman', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-021', 'name' => 'Lorenzo, Marilyn', 'username' => 'mlorenzo', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '12:30', 'break_start' => '08:40', 'status' => 'Activo', 'supervisor' => 'Yaremi Rahman', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-028', 'name' => 'Villa, Norma', 'username' => 'novilla', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '12:30', 'break_start' => '08:40', 'status' => 'Activo', 'supervisor' => 'Yaremi Rahman', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-017', 'name' => 'Montero, Ruth', 'username' => 'rmontero', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '12:30', 'break_start' => '08:20', 'status' => 'Activo', 'supervisor' => 'Yaremi Rahman', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-019', 'name' => 'Morales, Ruben', 'username' => 'Rubmorales', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '12:30', 'break_start' => '08:40', 'status' => 'Activo', 'supervisor' => 'Yaremi Rahman', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-024', 'name' => 'Polo, Tatiana', 'username' => 'tpolo', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '12:30', 'break_start' => '08:40', 'status' => 'Activo', 'supervisor' => 'Yaremi Rahman', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-025', 'name' => 'Plicet, Vanessa', 'username' => 'vplicett', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '12:30', 'break_start' => '08:40', 'status' => 'Activo', 'supervisor' => 'Yaremi Rahman', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-067', 'name' => 'Sanchez, Ariadna', 'username' => 'ariasanchez', 'channel' => 'Canal WEB', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:00', 'break_start' => '07:20', 'status' => 'Activo', 'supervisor' => 'Dixiana Guerrero', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-061', 'name' => 'Velez, Anyuri', 'username' => 'avelez', 'channel' => 'Canal WEB', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:00', 'break_start' => '07:00', 'status' => 'Activo', 'supervisor' => 'Dixiana Guerrero', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-060', 'name' => 'Cedeño, Daniska', 'username' => 'dancedeno', 'channel' => 'Canal WEB', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:00', 'status' => 'Activo', 'supervisor' => 'Dixiana Guerrero', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-062', 'name' => 'Bennett, Khiara', 'username' => 'kbennett', 'channel' => 'Canal WEB', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:15', 'status' => 'Activo', 'supervisor' => 'Dixiana Guerrero', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-068', 'name' => 'Cerrud, Lorena', 'username' => 'locerrud', 'channel' => 'Canal WEB', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:40', 'status' => 'Activo', 'supervisor' => 'Dixiana Guerrero', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-066', 'name' => 'Castro, Yasury', 'username' => 'yacastro', 'channel' => 'Canal WEB', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '06:00', 'lunch_start' => '11:45', 'break_start' => '08:40', 'status' => 'Activo', 'supervisor' => 'Dixiana Guerrero', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-034', 'name' => 'Graell, Aidil', 'username' => 'aigraell', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '10:30', 'status' => 'Activo', 'supervisor' => 'Lorena Guevara', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-031', 'name' => 'Ramirez, Batherline', 'username' => 'Bramirez', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '10:30', 'status' => 'Activo', 'supervisor' => 'Lorena Guevara', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-056', 'name' => 'Navarro, Cornelio', 'username' => 'conavarro', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '10:30', 'status' => 'Activo', 'supervisor' => 'Lorena Guevara', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-054', 'name' => 'Flores, Garla', 'username' => 'gaflores', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '10:30', 'status' => 'Activo', 'supervisor' => 'Lorena Guevara', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-033', 'name' => 'Coronado, Giovanni', 'username' => 'Gcoronado', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '10:30', 'status' => 'Activo', 'supervisor' => 'Lorena Guevara', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-053', 'name' => 'Man, Gabriela', 'username' => 'gman', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '10:30', 'status' => 'Activo', 'supervisor' => 'Lorena Guevara', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-055', 'name' => 'Moreno, Lilibeth', 'username' => 'lilmoreno', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '10:45', 'status' => 'Activo', 'supervisor' => 'Lorena Guevara', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-057', 'name' => 'Londoño, Nitzi', 'username' => 'Nlondono', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '10:45', 'status' => 'Activo', 'supervisor' => 'Lorena Guevara', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-029', 'name' => 'Castillero, Rayna', 'username' => 'raycastillero', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '10:45', 'status' => 'Activo', 'supervisor' => 'Lorena Guevara', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-030', 'name' => 'Moran, Victor', 'username' => 'vimoran', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '10:45', 'status' => 'Activo', 'supervisor' => 'Lorena Guevara', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-058', 'name' => 'Aviles, Xoshil', 'username' => 'xaviles', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '10:45', 'status' => 'Activo', 'supervisor' => 'Lorena Guevara', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-032', 'name' => 'Trejos, Zelhis', 'username' => 'Ztrejos', 'channel' => 'Canal Telefónico', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '10:45', 'status' => 'Activo', 'supervisor' => 'Lorena Guevara', 'jefe' => 'Karl Hubner'],
            ['code' => 'OP-069', 'name' => 'Cedeño, Carolyn', 'username' => 'cacedeno', 'channel' => 'Canal WEB', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '11:15', 'status' => 'Activo', 'supervisor' => 'Dixiana Guerrero', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-065', 'name' => 'Correa, Julieta', 'username' => 'julcorrea', 'channel' => 'Canal WEB', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '11:15', 'status' => 'Activo', 'supervisor' => 'Dixiana Guerrero', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-064', 'name' => 'Herrera, Maryory', 'username' => 'maryherrera', 'channel' => 'Canal WEB', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '10:30', 'status' => 'Activo', 'supervisor' => 'Dixiana Guerrero', 'jefe' => 'Antonia Tejada'],
            ['code' => 'OP-063', 'name' => 'Pineda, Yamileth', 'username' => 'ypineda', 'channel' => 'Canal WEB', 'shift_type' => 'Diurna Completa (8h)', 'shift_start' => '09:00', 'lunch_start' => '13:00', 'break_start' => '10:30', 'status' => 'Activo', 'supervisor' => 'Dixiana Guerrero', 'jefe' => 'Antonia Tejada'],
        ];
    }
}
