<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Operations;

use App\Modules\CoreModule\Models\User;
use App\Modules\OperationsModule\Actions\DetectAbandonmentRiskAction;
use App\Modules\OperationsModule\Actions\GenerateMonthlyAttendanceReportAction;
use App\Modules\OperationsModule\Actions\JustifyTardinessAction;
use App\Modules\OperationsModule\DTOs\JustifyTardinessDTO;
use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\OperationsModule\Models\AttendanceIncident;
use App\Modules\OperationsModule\Models\IncidentType;
use App\Modules\PersonnelModule\Models\Employee;
use Carbon\Carbon;
use Database\Seeders\IncidentTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CssrhAttendanceRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(IncidentTypeSeeder::class);
    }

    private function lateIncident(int $employeeId, string $date): AttendanceIncident
    {
        $type = IncidentType::where('code', 'LATE')->firstOrFail();

        return AttendanceIncident::create([
            'employee_id' => $employeeId,
            'incident_type_id' => $type->id,
            'incident_date' => $date,
        ]);
    }

    private function absentIncident(int $employeeId, string $date): AttendanceIncident
    {
        $type = IncidentType::where('code', 'ABSENT')->firstOrFail();

        return AttendanceIncident::create([
            'employee_id' => $employeeId,
            'incident_type_id' => $type->id,
            'incident_date' => $date,
        ]);
    }

    public function test_it_justifies_first_three_tardies_with_compensation(): void
    {
        $employee = Employee::factory()->create(['is_active' => true]);
        $boss = User::factory()->create();
        $incident = $this->lateIncident($employee->id, '2026-05-11');

        $action = app(JustifyTardinessAction::class);
        $result = $action->execute(new JustifyTardinessDTO($incident->id, $boss->id, 'Tráfico justificado'));

        $this->assertEquals('justified', $result->status);
        $this->assertTrue($result->requires_compensation);
        $this->assertNotNull($result->justified_at);
    }

    public function test_it_blocks_fourth_tardy_justification(): void
    {
        $employee = Employee::factory()->create(['is_active' => true]);

        // 4 tardanzas en mayo 2026.
        foreach (['2026-05-04', '2026-05-11', '2026-05-12', '2026-05-13'] as $date) {
            $this->lateIncident($employee->id, $date);
        }

        $fourth = AttendanceIncident::where('employee_id', $employee->id)
            ->where('incident_date', '2026-05-13')->firstOrFail();
        $boss = User::factory()->create();

        $this->expectException(AttendanceRuleException::class);

        app(JustifyTardinessAction::class)->execute(new JustifyTardinessDTO($fourth->id, $boss->id, 'Intento jefe'));

        $this->assertEquals('unjustified_mandatory', $fourth->refresh()->status);
    }

    public function test_it_detects_abandonment_after_three_consecutive_absences(): void
    {
        $employee = Employee::factory()->create(['is_active' => true]);

        foreach (['2026-05-11', '2026-05-12', '2026-05-13', '2026-05-14'] as $date) {
            $this->absentIncident($employee->id, $date);
        }

        $result = app(DetectAbandonmentRiskAction::class)->execute($employee->id, Carbon::parse('2026-05-14'));

        $this->assertTrue($result['is_abandonment']);
        $this->assertEquals(4, $result['consecutive_absences']);
    }

    public function test_it_generates_monthly_report_with_mandatory_counts(): void
    {
        $employee = Employee::factory()->create(['is_active' => true]);
        $this->lateIncident($employee->id, '2026-05-11');

        $report = app(GenerateMonthlyAttendanceReportAction::class)->execute(2026, 5);

        $this->assertCount(1, $report);
        $this->assertEquals($employee->id, $report->first()['employee_id']);
        $this->assertEquals(1, $report->first()['tardies']);
    }
}
