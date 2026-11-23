<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\ReportingModule\Livewire\ReportGenerator;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('redirects unauthenticated users to login', function (): void {
    $this->get('/reportes')
        ->assertRedirect('/login');
});

it('renders each report route for authorized users', function (string $route): void {
    $user = User::factory()->create();
    $user->assignRole('coordinator');

    $this->actingAs($user)
        ->get($route)
        ->assertOk();
})->with([
    '/reportes',
    '/reportes/attendance/absenteeism',
    '/reportes/attendance/tardiness',
    '/reportes/attendance/leaves',
    '/reportes/attendance/vacations',
    '/reportes/attendance/summary',
    '/reportes/activities/intraday',
    '/reportes/activities/period',
    '/reportes/volume/queue',
    '/reportes/volume/interval',
    '/reportes/volume/summary',
    '/reportes/performance/agent',
    '/reportes/performance/team',
    '/reportes/performance/ranking',
]);

it('mounts with correct category and subReport from route', function (): void {
    $user = User::factory()->create();
    $user->assignRole('coordinator');

    Livewire::actingAs($user)
        ->test(ReportGenerator::class, ['category' => 'volume', 'subReport' => 'interval'])
        ->assertSet('category', 'volume')
        ->assertSet('subReport', 'interval');
});

it('shows validation errors when date range is missing', function (): void {
    $user = User::factory()->create();
    $user->assignRole('coordinator');

    Livewire::actingAs($user)
        ->test(ReportGenerator::class)
        ->call('generate')
        ->assertHasErrors(['form.dateFrom', 'form.dateTo']);
});

it('shows validation error when dateFrom is after dateTo', function (): void {
    $user = User::factory()->create();
    $user->assignRole('coordinator');

    Livewire::actingAs($user)
        ->test(ReportGenerator::class)
        ->set('form.dateFrom', '2026-07-20')
        ->set('form.dateTo', '2026-07-15')
        ->call('generate')
        ->assertHasErrors(['form.dateTo']);
});

it('blocks roles without report permissions from accessing the generator', function (): void {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get('/reportes')
        ->assertForbidden();
});

it('allows authorized roles to access the generator', function (): void {
    $user = User::factory()->create();
    $user->assignRole('coordinator');

    Livewire::actingAs($user)
        ->test(ReportGenerator::class)
        ->assertOk();
});

it('rejects invalid report combinations with a not found response', function (): void {
    $user = User::factory()->create();
    $user->assignRole('coordinator');

    $this->actingAs($user)
        ->get('/reportes/attendance/nonexistent')
        ->assertNotFound();
});

it('limits supervisors to their own team', function (): void {
    $teamA = Team::factory()->create(['name' => 'Equipo A']);
    $teamB = Team::factory()->create(['name' => 'Equipo B']);

    $supervisor = User::factory()->create();
    $supervisor->assignRole('supervisor');

    Employee::factory()->create([
        'user_id' => $supervisor->id,
        'team_id' => $teamA->id,
        'is_active' => true,
    ]);

    $component = Livewire::actingAs($supervisor)
        ->test(ReportGenerator::class)
        ->set('form.dateFrom', '2026-07-01')
        ->set('form.dateTo', '2026-07-31')
        ->set('form.teamId', $teamB->id)
        ->call('generate');

    $component->assertSet('form.teamId', $teamA->id);
    $component->assertSee('Equipo A');
    $component->assertDontSee('Equipo B');
});

it('validates dates before exporting', function (): void {
    $user = User::factory()->create();
    $user->assignRole('coordinator');

    Livewire::actingAs($user)
        ->test(ReportGenerator::class)
        ->call('exportPdf')
        ->assertHasErrors(['form.dateFrom', 'form.dateTo']);
});

it('generates every exposed report with valid filters', function (string $category, string $subReport): void {
    $user = User::factory()->create();
    $user->assignRole('coordinator');

    $component = Livewire::actingAs($user)
        ->test(ReportGenerator::class, ['category' => $category, 'subReport' => $subReport])
        ->set('form.dateFrom', '2026-07-01')
        ->set('form.dateTo', '2026-07-31')
        ->call('generate');

    $component->assertSet('previewError', null);
    expect($component->get('preview'))->not->toBeNull();
})->with([
    ['attendance', 'absenteeism'],
    ['attendance', 'tardiness'],
    ['attendance', 'leaves'],
    ['attendance', 'vacations'],
    ['attendance', 'summary'],
    ['activities', 'intraday'],
    ['activities', 'period'],
    ['volume', 'queue'],
    ['volume', 'interval'],
    ['volume', 'summary'],
    ['performance', 'agent'],
    ['performance', 'team'],
    ['performance', 'ranking'],
]);

it('rejects date ranges longer than one year', function (): void {
    $user = User::factory()->create();
    $user->assignRole('coordinator');

    Livewire::actingAs($user)
        ->test(ReportGenerator::class)
        ->set('form.dateFrom', '2025-01-01')
        ->set('form.dateTo', '2026-07-01')
        ->call('generate')
        ->assertHasErrors(['form.dateTo']);
});
