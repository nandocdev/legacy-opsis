<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Wfm;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Actions\AuthorizeOvertimeAction;
use App\Modules\WfmModule\Models\CompensatoryBalance;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CssrhOvertimeRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_rejects_overtime_above_daily_jornada(): void
    {
        $employee = Employee::factory()->create();

        $this->expectException(AttendanceRuleException::class);
        app(AuthorizeOvertimeAction::class)->execute($employee->id, Carbon::parse('2026-09-02'), 480, 1200.0);
    }

    public function test_it_requires_dg_above_25_pct(): void
    {
        $employee = Employee::factory()->create();
        $action = app(AuthorizeOvertimeAction::class);

        // 6 días x 450min = 2700min x B/.5.50/h = B/.247.50 (<25% de 1000).
        foreach ([2, 3, 4, 5, 8, 9] as $day) {
            $action->execute($employee->id, Carbon::parse("2026-09-{$day}"), 450, 1000.0);
        }

        // 7mo día supera 25%: exige DG.
        $this->expectException(AttendanceRuleException::class);
        $action->execute($employee->id, Carbon::parse('2026-09-10'), 100, 1000.0);

        // Con DG aprobado pasa.
        $request = $action->execute($employee->id, Carbon::parse('2026-09-10'), 100, 1000.0, 'pago', ['dg_approved' => true]);
        $this->assertEquals('approved', $request->status);
    }

    public function test_it_approves_within_25_pct_and_credits_compensatory_with_fiscal_expiry(): void
    {
        $employee = Employee::factory()->create();

        // 400min a 5.50 = B/.36.67 sobre 1000 = 3.6%.
        $request = app(AuthorizeOvertimeAction::class)->execute(
            $employee->id, Carbon::parse('2026-11-15'), 400, 1000.0, 'compensatorio'
        );

        $this->assertEquals('compensated', $request->status);

        $balance = CompensatoryBalance::where('employee_id', $employee->id)->firstOrFail();
        // Q4 expira fin Q1 siguiente.
        $this->assertEquals('2027-03-31', $balance->expires_at->toDateString());
    }

    public function test_it_caps_viatic_transport(): void
    {
        $viatic = AuthorizeOvertimeAction::viatic(25.0);

        $this->assertEquals(4.00, $viatic['food']);
        $this->assertEquals(10.00, $viatic['transport']);
    }
}
