<?php

declare(strict_types=1);

use App\Modules\OperationsModule\Models\AttendanceIncident;
use App\Modules\OperationsModule\Models\IncidentType;
use App\Modules\PersonnelModule\Models\Employee;
use Database\Seeders\IncidentTypeSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(IncidentTypeSeeder::class);
});

it('permite incidencias de distinto tipo para el mismo empleado y día', function () {
    $employee = Employee::factory()->create();
    $late = IncidentType::where('code', 'LATE')->firstOrFail();
    $absent = IncidentType::where('code', 'ABSENT')->firstOrFail();

    AttendanceIncident::create([
        'employee_id' => $employee->id,
        'incident_type_id' => $late->id,
        'incident_date' => '2026-12-29',
    ]);

    AttendanceIncident::create([
        'employee_id' => $employee->id,
        'incident_type_id' => $absent->id,
        'incident_date' => '2026-12-29',
    ]);

    expect(AttendanceIncident::where('employee_id', $employee->id)->whereDate('incident_date', '2026-12-29')->count())->toBe(2);
});

it('rechaza duplicados de mismo empleado, tipo y día', function () {
    $employee = Employee::factory()->create();
    $late = IncidentType::where('code', 'LATE')->firstOrFail();

    AttendanceIncident::create([
        'employee_id' => $employee->id,
        'incident_type_id' => $late->id,
        'incident_date' => '2026-12-29',
    ]);

    try {
        AttendanceIncident::create([
            'employee_id' => $employee->id,
            'incident_type_id' => $late->id,
            'incident_date' => '2026-12-29',
        ]);
        $this->fail('Se esperaba violación del UNIQUE de attendance_incidents.');
    } catch (UniqueConstraintViolationException $exception) {
        expect($exception->getMessage())->toContain('attendance_incidents_employee_type_date_unique');
    }

    DB::rollBack();
    DB::beginTransaction();

    expect(AttendanceIncident::where('employee_id', $employee->id)->count())->toBe(0);
});
