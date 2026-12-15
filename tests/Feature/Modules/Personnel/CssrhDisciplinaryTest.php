<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Personnel;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\PersonnelModule\Actions\ApplySanctionAction;
use App\Modules\PersonnelModule\Actions\DesignateJatsAction;
use App\Modules\PersonnelModule\Models\Employee;
use Database\Seeders\RipSanctionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CssrhDisciplinaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RipSanctionCatalogSeeder::class);
    }

    public function test_it_applies_verbal_without_record_and_escalates_on_reincidence(): void
    {
        $employee = Employee::factory()->create();
        $action = app(ApplySanctionAction::class);

        $first = $action->execute($employee->id, 'RIP-2', now()->toDateString(), 'descargo');
        $this->assertFalse((bool) $first['case']->in_record);
        $this->assertFalse($first['reincidence']);

        // Segunda: escrita firme previa no cuenta (verbal no va al expediente) → primera vez de nuevo.
        $second = $action->execute($employee->id, 'RIP-4', now()->toDateString());
        $this->assertTrue((bool) $second['case']->in_record);
        $this->assertFalse($second['reincidence']);

        $third = $action->execute($employee->id, 'RIP-4', now()->toDateString());
        $this->assertTrue($third['reincidence']);
        $this->assertEquals('destitución', $third['case']->sanction_applied);
    }

    public function test_it_rejects_prescribed_action(): void
    {
        $employee = Employee::factory()->create();

        $this->expectException(AttendanceRuleException::class);
        app(ApplySanctionAction::class)->execute($employee->id, 'RIP-4', now()->subMonths(13)->toDateString());
    }

    public function test_it_designates_jats_with_five_members(): void
    {
        $employee = Employee::factory()->create();
        $members = Employee::factory()->count(5)->create();
        $case = app(ApplySanctionAction::class)->execute($employee->id, 'RIP-37', now()->toDateString());

        $panel = app(DesignateJatsAction::class)->execute(
            $case['case']->id,
            $members->pluck('id')->all(),
            now()->toDateString()
        );

        $this->assertCount(5, $panel->member_employee_ids);
        $this->assertEquals('active', $panel->status);
    }
}
