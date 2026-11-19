<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\WfmModule;

use App\Modules\CoreModule\Models\User;
use App\Modules\WfmModule\Livewire\WeeklyPlanning;
use App\Modules\WfmModule\Models\WeeklySchedule;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makePlanningUser(): User
{
    $user = User::factory()->create();
    $user->assignRole('wfm');

    return $user;
}

function nextMonday(): string
{
    return now()->addWeek()->startOfWeek()->toDateString();
}

test('planning list renders kpis and manage actions', function () {
    $user = makePlanningUser();

    WeeklySchedule::create([
        'week_start_date' => nextMonday(),
        'week_end_date' => now()->addWeek()->startOfWeek()->addDays(6)->toDateString(),
        'status' => 'draft',
    ]);

    $this->actingAs($user);

    Livewire::test(WeeklyPlanning::class)
        ->assertSee('Planificación semanal')
        ->assertSee('Gestionar Semana')
        ->assertSee('Total registradas');
});

test('planner can create a week starting on monday', function () {
    $user = makePlanningUser();
    $monday = nextMonday();

    $this->actingAs($user);

    Livewire::test(WeeklyPlanning::class)
        ->set('newStartDate', $monday)
        ->call('createNextWeek')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('weekly_schedules', [
        'week_start_date' => $monday,
        'status' => 'draft',
    ]);
});

test('planner cannot create a duplicate week start', function () {
    $user = makePlanningUser();
    $monday = nextMonday();

    WeeklySchedule::create([
        'week_start_date' => $monday,
        'week_end_date' => now()->addWeek()->startOfWeek()->addDays(6)->toDateString(),
        'status' => 'draft',
    ]);

    $this->actingAs($user);

    Livewire::test(WeeklyPlanning::class)
        ->set('newStartDate', $monday)
        ->call('createNextWeek')
        ->assertHasErrors(['newStartDate']);
});

test('planner cannot create a week starting on a non-monday', function () {
    $user = makePlanningUser();
    $tuesday = now()->addWeek()->startOfWeek()->addDay()->toDateString();

    $this->actingAs($user);

    Livewire::test(WeeklyPlanning::class)
        ->set('newStartDate', $tuesday)
        ->call('createNextWeek')
        ->assertHasErrors(['newStartDate']);

    $this->assertDatabaseMissing('weekly_schedules', ['week_start_date' => $tuesday]);
});
