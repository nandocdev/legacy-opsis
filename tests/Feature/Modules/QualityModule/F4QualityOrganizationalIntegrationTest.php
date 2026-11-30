<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Dashboard\BuildQualityDashboardAction;
use App\Modules\QualityModule\Actions\StoreFeedbackAction;
use App\Modules\QualityModule\DTOs\CreateFeedbackDTO;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Events\FeedbackAdded;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormVersion;
use App\Shared\Contracts\Connect\CallQueueLookupInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

it('F4.2-1: CallQueueLookupInterface expone colas evaluables de ConnectModule mediante contrato público', function () {
    $evaluable = CallQueue::create([
        'name' => 'Cola Evaluable F42',
        'csq_id' => 'csq-f42-1',
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);
    CallQueue::create([
        'name' => 'Cola No Evaluable F42',
        'csq_id' => 'csq-f42-2',
        'is_active' => true,
        'is_quality_evaluable' => false,
    ]);

    $lookup = app(CallQueueLookupInterface::class);
    $queues = $lookup->getQualityEvaluableQueues();

    expect(collect($queues)->pluck('id')->all())->toContain($evaluable->id)
        ->and($lookup->findById($evaluable->id)?->isQualityEvaluable)->toBeTrue();
});

it('F4.2-2: EvaluationPolicy, Evaluation::scopeVisibleTo y BuildQualityDashboardAction respetan UserOrganizationalScope', function () {
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F42-UA',
        'name' => 'Unidad QA A',
        'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F42-UB',
        'name' => 'Unidad QA B',
        'type' => 'unit',
    ]));

    $empA = Employee::factory()->create(['team_id' => null, 'is_active' => true]);
    $empB = Employee::factory()->create(['team_id' => null, 'is_active' => true]);

    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $empA->id,
        organizationalUnitId: $unitA->id,
        validFrom: now()->toDateString(),
    ));
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $empB->id,
        organizationalUnitId: $unitB->id,
        validFrom: now()->toDateString(),
    ));

    $queue = CallQueue::create([
        'name' => 'Cola QA Scope F42',
        'csq_id' => 'csq-f42-scope',
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $form = Form::create(['code' => 'QA-F42-'.uniqid(), 'name' => 'Form F42', 'is_active' => true]);
    $version = FormVersion::create(['form_id' => $form->id, 'version' => 1, 'status' => 'published', 'published_at' => now(), 'source' => 'test']);
    $evaluator = User::factory()->create(['is_active' => true]);

    $evalA = Evaluation::create([
        'employee_id' => $empA->id,
        'evaluator_id' => $evaluator->id,
        'queue_id' => $queue->id,
        'form_version_id' => $version->id,
        'evaluation_purpose' => EvaluationPurpose::Operational->value,
        'status' => EvaluationStatus::InProgress->value,
        'dteval' => now()->toDateString(),
        'score' => 92,
    ]);
    $evalB = Evaluation::create([
        'employee_id' => $empB->id,
        'evaluator_id' => $evaluator->id,
        'queue_id' => $queue->id,
        'form_version_id' => $version->id,
        'evaluation_purpose' => EvaluationPurpose::Operational->value,
        'status' => EvaluationStatus::InProgress->value,
        'dteval' => now()->toDateString(),
        'score' => 85,
    ]);

    Permission::firstOrCreate(['name' => 'quality.evaluations.view', 'guard_name' => 'web']);
    $scopedUser = User::factory()->create(['is_active' => true]);
    $scopedUser->givePermissionTo('quality.evaluations.view');
    UserOrganizationalScope::query()->create([
        'user_id' => $scopedUser->id,
        'organizational_unit_id' => $unitA->id,
        'include_descendants' => false,
        'valid_from' => now()->subDay()->toDateString(),
    ]);

    expect($scopedUser->can('view', $evalA))->toBeTrue()
        ->and($scopedUser->can('view', $evalB))->toBeFalse();

    $visibleIds = Evaluation::query()->visibleTo($scopedUser)->pluck('id')->all();
    expect($visibleIds)->toContain($evalA->id)
        ->and($visibleIds)->not->toContain($evalB->id);

    $dashboard = app(BuildQualityDashboardAction::class)->execute([
        'date_from' => now()->toDateString(),
        'date_to' => now()->toDateString(),
        'organizational_unit_id' => $unitA->id,
    ], $scopedUser);

    expect($dashboard['in_progress'])->toBe(1);
});

it('F4.2-3: eventos de QualityModule usan DB::afterCommit y no se despachan si la transacción hace rollback', function () {
    Event::fake([FeedbackAdded::class]);

    $queue = CallQueue::create([
        'name' => 'Cola AfterCommit F42',
        'csq_id' => 'csq-f42-commit',
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);
    $form = Form::create(['code' => 'QA-AC-'.uniqid(), 'name' => 'Form AC', 'is_active' => true]);
    $version = FormVersion::create(['form_id' => $form->id, 'version' => 1, 'status' => 'published', 'published_at' => now(), 'source' => 'test']);
    $emp = Employee::factory()->create(['is_active' => true]);
    $actor = User::factory()->create(['is_active' => true]);
    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    $actor->assignRole('admin');

    $evaluation = Evaluation::create([
        'employee_id' => $emp->id,
        'evaluator_id' => $actor->id,
        'queue_id' => $queue->id,
        'form_version_id' => $version->id,
        'evaluation_purpose' => EvaluationPurpose::Operational->value,
        'status' => EvaluationStatus::Completed->value,
        'dteval' => now()->toDateString(),
        'score' => 90,
    ]);

    try {
        DB::transaction(function () use ($evaluation, $actor): void {
            app(StoreFeedbackAction::class)->execute(new CreateFeedbackDTO(
                evaluation_id: $evaluation->id,
                obsfeed: 'Feedback que hará rollback',
                created_by: $actor->id,
            ));

            throw new RuntimeException('Rollback forzado');
        });
    } catch (RuntimeException) {
    }

    Event::assertNotDispatched(FeedbackAdded::class);
});
