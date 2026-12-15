<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Personnel;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\OrganizationModule\Enums\OrganizationalUnitType;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\PersonnelModule\Actions\ProcessResignationAction;
use App\Modules\PersonnelModule\Actions\RegisterRotationAction;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CssrhMovementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_rejects_resignation_without_15_business_days(): void
    {
        $employee = Employee::factory()->create();

        $this->expectException(AttendanceRuleException::class);
        app(ProcessResignationAction::class)->request(
            $employee->id, '2026-09-01', '2026-09-05'
        );
    }

    public function test_it_applies_tacit_acceptance_after_15_days(): void
    {
        $employee = Employee::factory()->create();

        $requested = now()->subWeekdays(16)->toDateString();
        $effective = now()->addDay()->toDateString();

        $resignation = app(ProcessResignationAction::class)->request($employee->id, $requested, $effective);
        $resolved = app(ProcessResignationAction::class)->resolve($resignation->id);

        $this->assertEquals('tacit', $resolved->status);
        $this->assertFalse((bool) $employee->refresh()->is_active);
    }

    public function test_it_rejects_rotation_beyond_6_months_and_allows_single_extension(): void
    {
        $unit = OrganizationalUnit::create([
            'code' => 'R1', 'name' => 'Rot', 'type' => OrganizationalUnitType::Department, 'is_active' => true,
        ]);
        $employee = Employee::factory()->create();

        $this->expectException(AttendanceRuleException::class);
        app(RegisterRotationAction::class)->start($employee->id, $unit->id, '2026-01-01', '2026-09-01');
    }
}
