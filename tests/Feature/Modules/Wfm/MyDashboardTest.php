<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Wfm;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\WfmModule\Actions\GetMyDashboardAction;
use App\Modules\WfmModule\Livewire\MyDashboard;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Shared\Helpers\MenuHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MyDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_incluye_mi_dashboard_para_todo_autenticado(): void
    {
        $user = User::factory()->create();
        $items = MenuHelper::getSidebarItems($user);
        $miTrabajo = $items->firstWhere('label', 'Mi Trabajo');

        $this->assertNotNull($miTrabajo);
        $labels = collect($miTrabajo['submenu'])->pluck('label');
        $this->assertContains('Mi Dashboard', $labels);
    }

    public function test_action_retorna_dto_con_self_scope(): void
    {
        $employee = Employee::factory()->create();
        $other = Employee::factory()->create();

        LeaveRequest::create([
            'employee_id' => $employee->id, 'type' => 'personal',
            'start_time' => now()->subDays(2), 'end_time' => now()->subDays(2)->addHours(4),
            'minutes' => 240, 'status' => 'approved', 'reason' => 'x',
        ]);
        $evaluator = User::factory()->create();
        Evaluation::create(['employee_id' => $other->id, 'evaluator_id' => $evaluator->id, 'score_final' => 100, 'dteval' => now()->subDays(5), 'tmeval' => now()->subDays(5), 'status' => 'completed']);
        Evaluation::create(['employee_id' => $employee->id, 'evaluator_id' => $evaluator->id, 'score_final' => 85, 'dteval' => now()->subDays(3), 'tmeval' => now()->subDays(3), 'status' => 'completed']);

        $dto = app(GetMyDashboardAction::class)->execute($employee, 30);

        $this->assertEquals(85.0, $dto->kpis['calidad_promedio']);
        $this->assertEquals(1, $dto->kpis['ausentismo_dias']);
        $this->assertCount(1, $dto->leaves['recientes']);
    }

    public function test_ruta_my_dashboard_requiere_auth_y_renderiza(): void
    {
        $this->get(route('schedules.my-dashboard'))->assertRedirect(route('login'));

        $user = User::factory()->create();
        $employee = Employee::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('schedules.my-dashboard'))->assertOk();
        Livewire::test(MyDashboard::class)->assertOk();
    }
}
