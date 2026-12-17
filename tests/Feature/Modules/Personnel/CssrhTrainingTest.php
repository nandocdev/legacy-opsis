<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Personnel;

use App\Modules\CoreModule\Models\User;
use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\PersonnelModule\Actions\RegisterPerformanceEvaluationAction;
use App\Modules\PersonnelModule\Actions\RegisterTrainingAction;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CssrhTrainingTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_registers_training_with_certificate_deadline_and_permanence(): void
    {
        $employee = Employee::factory()->create();

        ['record' => $record, 'permanence_until' => $until] = app(RegisterTrainingAction::class)
            ->execute($employee->id, 16.0, 'taller', true, '2026-03-01');

        $this->assertEquals('2026-03-31', $record->certificate_due_at->toDateString());
        // 16h = 2 días x2 = 4 días.
        $this->assertEquals('2026-03-05', $until);
        $this->assertEquals(16.0, RegisterTrainingAction::yearlyHours($employee->id, 2026));
    }

    public function test_it_rejects_short_ordinary_evaluation_period(): void
    {
        $employee = Employee::factory()->create();
        $boss = User::factory()->create();

        $this->expectException(AttendanceRuleException::class);
        app(RegisterPerformanceEvaluationAction::class)->execute(
            $employee->id, 'ordinaria', '2026-01-01', '2026-02-01', 'satisfactorio', $boss->id
        );
    }

    public function test_it_flags_dismissal_risk_on_two_unsatisfactory(): void
    {
        $employee = Employee::factory()->create();
        $boss = User::factory()->create();
        $action = app(RegisterPerformanceEvaluationAction::class);

        $first = $action->execute($employee->id, 'ordinaria', '2025-01-01', '2025-12-31', 'no_satisfactorio', $boss->id);
        $this->assertFalse($first['dismissal_risk']);

        $second = $action->execute($employee->id, 'ordinaria', '2026-01-01', '2026-12-31', 'no_satisfactorio', $boss->id);
        $this->assertTrue($second['dismissal_risk']);
    }
}
