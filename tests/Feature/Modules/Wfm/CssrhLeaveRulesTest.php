<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Wfm;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Actions\AccrueSickLeaveAction;
use App\Modules\WfmModule\Actions\CreateLeaveRequestAction;
use App\Modules\WfmModule\DTOs\CreateLeaveRequestDTO;
use App\Modules\WfmModule\Models\SickLeaveLedger;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class CssrhLeaveRulesTest extends TestCase
{
    use RefreshDatabase;

    private function dto(int $employeeId, string $type, string $start, string $end, int $minutes = 480): CreateLeaveRequestDTO
    {
        return new CreateLeaveRequestDTO(
            employeeId: $employeeId,
            type: $type,
            startTime: Carbon::parse($start),
            endTime: Carbon::parse($end),
            minutes: $minutes,
            reason: 'Motivo de prueba con longitud suficiente',
        );
    }

    public function test_it_accrues_sick_leave_one_day_per_24_worked(): void
    {
        $employee = Employee::factory()->create();

        $ledger = app(AccrueSickLeaveAction::class)->execute($employee->id, 48);

        $this->assertEquals(2, (float) $ledger->accrued_days);
        $this->assertDatabaseHas('sick_leave_ledgers', ['employee_id' => $employee->id]);
    }

    public function test_it_caps_sick_leave_at_15_days(): void
    {
        $employee = Employee::factory()->create();

        $ledger = app(AccrueSickLeaveAction::class)->execute($employee->id, 24 * 20);

        $this->assertEquals(15, (float) $ledger->accrued_days);
    }

    public function test_it_rejects_sick_leave_without_balance(): void
    {
        $employee = Employee::factory()->create();

        $this->expectException(AttendanceRuleException::class);

        app(CreateLeaveRequestAction::class)->execute(
            $this->dto($employee->id, 'enfermedad_no_profesional', '2026-06-01 08:00', '2026-06-01 17:00'),
            1
        );
    }

    public function test_it_accepts_sick_leave_with_balance_and_rejects_duplicate_marriage(): void
    {
        Event::fake();
        $employee = Employee::factory()->create();
        SickLeaveLedger::create(['employee_id' => $employee->id, 'year' => 2026, 'accrued_days' => 5, 'consumed_days' => 0]);

        $leave = app(CreateLeaveRequestAction::class)->execute(
            $this->dto($employee->id, 'enfermedad_no_profesional', '2026-06-01 08:00', '2026-06-01 17:00'),
            1
        );

        $this->assertEquals('pending', $leave->status);

        // Matrimonio: primera vez con preaviso suficiente pasa.
        $start = now()->addWeekdays(20)->setTime(8, 0);
        $end = $start->copy()->addWeekdays(2)->setTime(17, 0);
        $first = app(CreateLeaveRequestAction::class)->execute(
            new CreateLeaveRequestDTO($employee->id, 'matrimonio', $start, $end, 480, 'Matrimonio primera vez motivo largo'),
            1,
            ['is_first_marriage' => false]
        );
        $this->assertEquals('pending', $first->status);

        // Segunda vez se rechaza.
        $this->expectException(AttendanceRuleException::class);
        app(CreateLeaveRequestAction::class)->execute(
            new CreateLeaveRequestDTO($employee->id, 'matrimonio', $start->copy()->addWeek(), $end->copy()->addWeek(), 480, 'Segundo matrimonio motivo largo'),
            1,
            ['is_first_marriage' => true]
        );
    }

    public function test_it_rejects_bereavement_exceeding_group_limit(): void
    {
        $employee = Employee::factory()->create();

        $this->expectException(AttendanceRuleException::class);

        // Grupo 3: máximo 1 día hábil, se solicitan 3.
        app(CreateLeaveRequestAction::class)->execute(
            $this->dto($employee->id, 'duelo', '2026-06-01 08:00', '2026-06-03 17:00'),
            1,
            ['kinship_group' => 3]
        );
    }
}
