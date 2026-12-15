<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Personnel;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\PersonnelModule\Actions\RecordMedicalFitnessAction;
use App\Modules\PersonnelModule\Actions\RegisterAppointmentAction;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CssrhAppointmentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_rejects_appointment_without_pre_employment_exam(): void
    {
        $employee = Employee::factory()->create(['hire_date' => '2026-01-01']);

        $this->expectException(AttendanceRuleException::class);
        app(RegisterAppointmentAction::class)->execute($employee->id, 'permanente', '2026-01-01');
    }

    public function test_it_rejects_fixed_term_over_one_year(): void
    {
        $employee = Employee::factory()->create(['hire_date' => '2026-01-01']);
        app(RecordMedicalFitnessAction::class)->execute($employee->id, 'preocupacional', '2025-12-20', true);

        $this->expectException(AttendanceRuleException::class);
        app(RegisterAppointmentAction::class)->execute($employee->id, 'definido', '2026-01-01', '2027-06-01');
    }

    public function test_it_registers_appointment_and_annual_fitness(): void
    {
        $employee = Employee::factory()->create(['hire_date' => '2026-01-01']);
        app(RecordMedicalFitnessAction::class)->execute($employee->id, 'preocupacional', '2025-12-20', true);

        $appointment = app(RegisterAppointmentAction::class)->execute($employee->id, 'permanente', '2026-01-01', null, true);
        $this->assertEquals('permanente', $appointment->type);

        $fitness = app(RecordMedicalFitnessAction::class)->execute($employee->id, 'anual', '2026-06-01', true);
        $this->assertEquals('2027-06-01', $fitness->next_due_at->toDateString());
    }
}
