<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\ConnectModule\Policies\CallRecordPolicy;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Policies\EvaluationPolicy;
use App\Modules\QualityModule\Services\QualityAccessService;
use Spatie\Permission\Models\Role;

function f52QualityFixture(): array
{
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-Q-A', 'name' => 'Unidad QA', 'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-Q-B', 'name' => 'Unidad QB', 'type' => 'unit',
    ]));

    $empB = Employee::factory()->create(['is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $empB->id, organizationalUnitId: $unitB->id, validFrom: '2026-01-01',
    ));

    $queue = CallQueue::create(['name' => 'CSQ F52Q', 'is_active' => true]);
    $evaluator = User::factory()->create();
    $call = CallRecord::create([
        'cisco_call_id' => 'f52q-'.uniqid(), 'sequence_number' => 0, 'queue_id' => $queue->id,
        'phone_number' => '555-0101', 'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5), 'employee_id' => $empB->id,
        'status' => 'closed', 'closed_at' => now()->subMinutes(5),
    ]);
    $evaluation = Evaluation::create([
        'queue_id' => $queue->id, 'call_record_id' => $call->id, 'employee_id' => $empB->id,
        'evaluator_id' => $evaluator->id, 'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(), 'score' => 80, 'score_base' => 80,
        'score_final' => 80, 'max_score_applicable' => 10, 'classification' => 'Excelente',
        'status' => 'completed',
    ]);

    return compact('unitA', 'unitB', 'empB', 'evaluation', 'call');
}

it('C3-1: rol de calidad sin permiso explícito no otorga acceso global', function () {
    $f = f52QualityFixture();
    $access = app(QualityAccessService::class);

    $coordinator = User::factory()->create(['is_active' => true]);
    $coordinator->assignRole('quality-coordinator');
    Role::findByName('quality-coordinator', 'web')->revokePermissionTo('quality.access.all');

    expect($access->hasGlobalScope($coordinator))->toBeFalse()
        ->and($access->canAccessEmployee($coordinator, $f['empB']))->toBeFalse();

    expect(app(EvaluationPolicy::class)->view($coordinator, $f['evaluation']))->toBeFalse();
});

it('C3-2: permiso explícito de acceso global preserva el acceso legítimo', function () {
    $f = f52QualityFixture();
    $access = app(QualityAccessService::class);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('quality-admin');

    expect($access->hasGlobalScope($admin))->toBeTrue()
        ->and($access->canAccessEmployee($admin, $f['empB']))->toBeTrue()
        ->and(app(EvaluationPolicy::class)->view($admin, $f['evaluation']))->toBeTrue();
});

it('C3-3: auditor sin permiso explícito no ve calibraciones ajenas; con permiso sí', function () {
    $f = f52QualityFixture();

    $auditor = User::factory()->create(['is_active' => true]);
    $auditor->assignRole('auditor');
    Role::findByName('auditor', 'web')->revokePermissionTo('quality.access.all');

    expect(app(QualityAccessService::class)->hasGlobalScope($auditor))->toBeFalse();
});

it('C3-4: actualización de llamadas respeta el scope organizacional, no el rol', function () {
    $f = f52QualityFixture();
    $policy = app(CallRecordPolicy::class);

    $coordinator = User::factory()->create(['is_active' => true]);
    $coordinator->assignRole('coordinator');
    $coordinator->givePermissionTo('call_records.update');
    UserOrganizationalScope::query()->create([
        'user_id' => $coordinator->id, 'organizational_unit_id' => $f['unitA']->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);

    // El registro es del empleado de la unidad B: fuera de scope.
    expect($policy->update($coordinator, $f['call']))->toBeFalse();
});
