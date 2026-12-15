<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Wfm;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Actions\AccrueVacationAction;
use App\Modules\WfmModule\Actions\CreateLeaveRequestAction;
use App\Modules\WfmModule\DTOs\CreateLeaveRequestDTO;
use App\Modules\WfmModule\Models\VacationLedger;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class CssrhVacationRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_accrues_one_day_per_eleven_worked(): void
    {
        $employee = Employee::factory()->create();

        $ledger = app(AccrueVacationAction::class)->execute($employee->id, 22);

        $this->assertEquals(2, (float) $ledger->accrued_days);
    }

    public function test_it_rejects_vacation_starting_weekend(): void
    {
        Event::fake();
        $employee = Employee::factory()->create();
        VacationLedger::create(['employee_id' => $employee->id, 'accrued_days' => 30, 'consumed_days' => 0]);

        // Sábado 2026-08-01.
        $this->expectException(AttendanceRuleException::class);
        app(CreateLeaveRequestAction::class)->execute(new CreateLeaveRequestDTO(
            $employee->id, 'vacaciones', Carbon::parse('2026-08-01 08:00'), Carbon::parse('2026-08-10 17:00'), 4800, 'Vacaciones motivo suficientemente largo'
        ), 1);
    }

    public function test_it_rejects_fraction_below_seven_days(): void
    {
        Event::fake();
        $employee = Employee::factory()->create();
        VacationLedger::create(['employee_id' => $employee->id, 'accrued_days' => 30, 'consumed_days' => 0]);

        // Lunes 2026-09-01 (día 1) pero solo 2 días.
        $this->expectException(AttendanceRuleException::class);
        app(CreateLeaveRequestAction::class)->execute(new CreateLeaveRequestDTO(
            $employee->id, 'vacation', Carbon::parse('2026-09-01 08:00'), Carbon::parse('2026-09-02 17:00'), 960, 'Vacaciones motivo suficientemente largo'
        ), 1, ['dg_exception' => true]);
    }

    public function test_it_accepts_valid_vacation_day_one(): void
    {
        Event::fake();
        $employee = Employee::factory()->create();
        VacationLedger::create(['employee_id' => $employee->id, 'accrued_days' => 30, 'consumed_days' => 0]);

        // 2026-09-01 es lunes día 1, 10 días corridos.
        $leave = app(CreateLeaveRequestAction::class)->execute(new CreateLeaveRequestDTO(
            $employee->id, 'vacaciones', Carbon::parse('2026-09-01 08:00'), Carbon::parse('2026-09-10 17:00'), 4800, 'Vacaciones motivo suficientemente largo'
        ), 1, ['dg_exception' => true]);

        $this->assertEquals('pending', $leave->status);
        $this->assertEquals('vacaciones', $leave->type);
    }
}
