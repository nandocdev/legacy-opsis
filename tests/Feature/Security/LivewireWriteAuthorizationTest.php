<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\DocumentationModule\Livewire\Admin\ManageWikiArticles;
use App\Modules\OperationsModule\Livewire\CapacityDashboard;
use App\Modules\OperationsModule\Livewire\ForecastManager;
use App\Modules\PersonnelModule\Livewire\ListEmployees;
use App\Modules\QualityModule\Livewire\CriteriaForm;
use App\Modules\WfmModule\Livewire\ManageScheduledActivities;
use App\Modules\WfmModule\Livewire\ManageSchedules;
use App\Modules\WfmModule\Livewire\OperationalSettings;
use Livewire\Livewire;

it('denies manage schedules component and route without permission', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(ManageSchedules::class)->assertForbidden();
    $this->get(route('schedules.shifts'))->assertForbidden();
});

it('denies scheduled activities writes without catalog permission', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(ManageScheduledActivities::class)->assertForbidden();
});

it('denies wiki administration component without articles.manage', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(ManageWikiArticles::class)->assertForbidden();
});

it('denies criteria form without quality criteria permission', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(CriteriaForm::class)->assertForbidden();
});

it('denies operational settings goal mutations without settings permission', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(OperationalSettings::class)
        ->set('newGoalKey', 'goal_test')
        ->set('newGoalLabel', 'Meta de prueba')
        ->call('addGoal')
        ->assertForbidden();
});

it('denies forecast and capacity writes without analytics permission', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(ForecastManager::class)
        ->call('publishVersion', 'non-existent')
        ->assertForbidden();

    Livewire::test(CapacityDashboard::class)
        ->call('publishPlan', 'non-existent')
        ->assertForbidden();
});

it('denies cisco employee sync without employees.import permission', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(ListEmployees::class)
        ->call('syncWithCisco')
        ->assertForbidden();
});
