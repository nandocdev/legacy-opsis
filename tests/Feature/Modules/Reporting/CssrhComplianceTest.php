<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Reporting;

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\ReportingModule\Actions\GetComplianceStatusAction;
use App\Modules\WfmModule\Models\SickLeaveLedger;
use App\Modules\WfmModule\Models\VacationLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CssrhComplianceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_aggregates_compliance_status(): void
    {
        $employee = Employee::factory()->create();
        SickLeaveLedger::create(['employee_id' => $employee->id, 'year' => 2026, 'accrued_days' => 5, 'consumed_days' => 1]);
        VacationLedger::create(['employee_id' => $employee->id, 'accrued_days' => 10, 'consumed_days' => 2]);

        $status = app(GetComplianceStatusAction::class)->execute($employee->id, 2026, 5);

        $this->assertEquals($employee->id, $status['employee_id']);
        $this->assertEquals(4.0, $status['sick_balance']);
        $this->assertEquals(8.0, $status['vacation_balance']);
        $this->assertFalse($status['training_compliant']);
        $this->assertEquals(0, $status['active_sanctions']);
    }
}
