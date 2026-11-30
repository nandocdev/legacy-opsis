<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Listeners\SyncOrganizationalResponsibilityScopeListener;
use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\HelpdeskModule\Livewire\MyTickets;
use App\Modules\HelpdeskModule\Models\HelpdeskCategory;
use App\Modules\HelpdeskModule\Models\HelpdeskTicket;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\Events\OrganizationalUnitResponsibilityEnded;
use App\Modules\OrganizationModule\Livewire\ListPositions;
use App\Modules\OrganizationModule\Models\Department;
use App\Modules\OrganizationModule\Models\Directorate;
use App\Modules\OrganizationModule\Models\Position;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Interactions\FindEligibleCallRecordsAction;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\ReportingModule\Livewire\ReportGenerator;
use App\Modules\ReportingModule\Policies\ReportPolicy;
use App\Modules\WorkflowsModule\Livewire\PendingApprovals;
use App\Modules\WorkflowsModule\Models\WorkflowApproval;
use App\Modules\WorkflowsModule\Models\WorkflowRequest;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

it('P0-1: SyncOrganizationalResponsibilityScopeListener no falla cuando valid_from del scope derivado supera effectiveDate futuro', function () {
    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P0-U1',
        'name' => 'Unidad P0',
        'type' => 'unit',
    ]));

    $user = User::factory()->create(['is_active' => true]);
    $employee = Employee::factory()->create(['user_id' => $user->id, 'is_active' => true]);

    $scope = UserOrganizationalScope::query()->create([
        'user_id' => $user->id,
        'organizational_unit_id' => $unit->id,
        'include_descendants' => false,
        'valid_from' => now()->addDays(10)->toDateString(),
        'valid_until' => null,
        'reason' => "auto:unit_responsibility:{$unit->id}",
    ]);

    $listener = app(SyncOrganizationalResponsibilityScopeListener::class);

    expect(fn () => $listener->handleEnded(new OrganizationalUnitResponsibilityEnded(
        responsibilityId: 1,
        unitId: $unit->id,
        employeeId: $employee->id,
        validUntil: now()->addDays(2)->toDateString(),
        endedBy: $user->id,
    )))->not->toThrow(Throwable::class);

    $scope->refresh();
    expect($scope->revoked_at !== null || $scope->valid_until === null || $scope->valid_until->toDateString() >= $scope->valid_from->toDateString())->toBeTrue();
});

it('P0-2: FindEligibleCallRecordsAction no otorga visibilidad global a usuario sin Employee ni Team supervisor', function () {
    $queue = CallQueue::create([
        'name' => 'Cola P0 Quality',
        'csq_id' => 'csq-p0-'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    QueueConfiguration::create([
        'queue_id' => $queue->id,
        'is_active' => true,
        'auto_sample_enabled' => true,
        'valid_from' => now()->subDay()->toDateString(),
    ]);

    $agent = Employee::factory()->create(['is_active' => true]);

    CallRecord::create([
        'cisco_call_id' => 'p0-call-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-0199',
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => $agent->id,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(5),
    ]);

    $unlinkedUser = User::factory()->create(['is_active' => true]);

    $results = app(FindEligibleCallRecordsAction::class)->execute(
        viewerId: $unlinkedUser->id,
    );

    expect($results->total())->toBe(0);
});

it('P0-3: ReportPolicy y ReportGenerator permiten acceso a usuario con UserOrganizationalScope aunque no tenga team_id', function () {
    Permission::firstOrCreate(['name' => 'reports.attendance.view', 'guard_name' => 'web']);
    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P0-REP-U1',
        'name' => 'Unidad Reportes P0',
        'type' => 'unit',
    ]));

    $user = User::factory()->create(['is_active' => true]);
    $user->givePermissionTo('reports.attendance.view');

    UserOrganizationalScope::query()->create([
        'user_id' => $user->id,
        'organizational_unit_id' => $unit->id,
        'include_descendants' => true,
        'valid_from' => now()->subDay()->toDateString(),
    ]);

    $policy = app(ReportPolicy::class);

    expect($policy->viewTeam($user))->toBeTrue()
        ->and($policy->accessibleOrganizationalUnitIds($user))->toContain($unit->id);

    $this->actingAs($user);

    Livewire::test(ReportGenerator::class)
        ->assertOk();
});

it('P0-4: EmployeePolicy restringe salaryView, salaryEdit y delete/forceDelete según alcance organizacional', function () {
    Permission::firstOrCreate(['name' => 'employees.salary.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'employees.salary.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'employees.delete.others', 'guard_name' => 'web']);

    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P0-EMP-A',
        'name' => 'Unidad Emp A',
        'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P0-EMP-B',
        'name' => 'Unidad Emp B',
        'type' => 'unit',
    ]));

    $teamA = Team::create(['name' => 'Team P0 A', 'is_active' => true]);
    $teamB = Team::create(['name' => 'Team P0 B', 'is_active' => true]);

    $actorUser = User::factory()->create(['is_active' => true]);
    $actorUser->givePermissionTo(['employees.salary.view', 'employees.salary.edit', 'employees.delete.others']);
    $actorEmp = Employee::factory()->create(['user_id' => $actorUser->id, 'team_id' => $teamA->id, 'is_active' => true]);

    $unitBEmployee = Employee::factory()->create(['team_id' => $teamB->id, 'is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $unitBEmployee->id,
        organizationalUnitId: $unitB->id,
        validFrom: now()->toDateString(),
        assignedBy: $actorUser->id,
    ));

    // Actor tiene scope solo en unitA, NO en unitB
    UserOrganizationalScope::query()->create([
        'user_id' => $actorUser->id,
        'organizational_unit_id' => $unitA->id,
        'include_descendants' => false,
        'valid_from' => now()->subDay()->toDateString(),
    ]);

    expect($actorUser->can('salaryView', $unitBEmployee))->toBeFalse()
        ->and($actorUser->can('salaryEdit', $unitBEmployee))->toBeFalse();

    // Si otorgamos scope sobre unitB, delete debe respetar el alcance organizacional aunque team_id sea distinto
    UserOrganizationalScope::query()->create([
        'user_id' => $actorUser->id,
        'organizational_unit_id' => $unitB->id,
        'include_descendants' => false,
        'valid_from' => now()->subDay()->toDateString(),
    ]);

    expect($actorUser->can('delete', $unitBEmployee))->toBeTrue();
});

it('P0-5a: PendingApprovals resuelve aprobaciones usando users.id aunque employees.id sea diferente', function () {
    Permission::firstOrCreate(['name' => 'workflows.viewAny', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'workflows.approve', 'guard_name' => 'web']);

    // Crear empleados extra para garantizar que employee->id != user->id
    Employee::factory()->count(3)->create();

    $requesterUser = User::factory()->create(['is_active' => true]);
    $approverUser = User::factory()->create(['is_active' => true]);
    $approverUser->givePermissionTo(['workflows.viewAny', 'workflows.approve']);
    $approverEmployee = Employee::factory()->create(['user_id' => $approverUser->id, 'is_active' => true]);

    expect($approverEmployee->id)->not->toBe($approverUser->id);

    $workflow = WorkflowRequest::create([
        'requestable_type' => 'leave_request',
        'requestable_id' => 1,
        'type' => 'leave',
        'requester_id' => $requesterUser->id,
        'status' => 'pending',
    ]);

    WorkflowApproval::create([
        'workflow_request_id' => $workflow->id,
        'step_order' => 1,
        'approver_id' => $approverUser->id,
        'status' => 'pending',
    ]);

    $this->actingAs($approverUser);

    Livewire::test(PendingApprovals::class)
        ->call('approve', $workflow->id);

    expect($workflow->fresh()->status->value ?? $workflow->fresh()->status)->toBe('approved');
});

it('P0-5b: MyTickets consulta creator_id por users.id aunque employees.id sea diferente', function () {
    Employee::factory()->count(3)->create();

    $user = User::factory()->create(['is_active' => true]);
    $employee = Employee::factory()->create(['user_id' => $user->id, 'is_active' => true]);
    expect($employee->id)->not->toBe($user->id);

    $category = HelpdeskCategory::factory()->create(['is_active' => true]);
    $ticket = HelpdeskTicket::factory()->create([
        'creator_id' => $user->id,
        'category_id' => $category->id,
        'subject' => 'Ticket P0 User Domain',
    ]);

    $this->actingAs($user);

    Livewire::test(MyTickets::class)
        ->assertSee('Ticket P0 User Domain');
});

it('P0-6: ListPositions bloquea delete a usuario autenticado sin permisos', function () {
    $directorate = Directorate::create(['name' => 'Dir P0']);
    $department = Department::create(['directorate_id' => $directorate->id, 'name' => 'Dept P0']);
    $position = Position::create([
        'department_id' => $department->id,
        'name' => 'Posición P0',
        'position_code' => 'P0-POS',
    ]);

    $unprivilegedUser = User::factory()->create(['is_active' => true]);
    $this->actingAs($unprivilegedUser);

    Livewire::test(ListPositions::class)->assertForbidden();

    expect(fn () => (new ListPositions)->delete($position->id))
        ->toThrow(AuthorizationException::class);

    expect(Position::find($position->id))->not->toBeNull();
});
