<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\StoreEvaluationAction;
use App\Modules\QualityModule\DTOs\CreateEvaluationDTO;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Exceptions\EvaluationAlreadyExistsException;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;

function duplicateEvaluationFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_DUP_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);
    $employee = Employee::factory()->create();
    $user = User::factory()->create();

    $call = CallRecord::create([
        'cisco_call_id' => 'call-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-0101',
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => $employee->id,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(5),
    ]);

    $criteria = Criteria::create(['code' => 'DUP-'.uniqid()]);
    $version = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio dup',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);

    $dto = new CreateEvaluationDTO(
        queue_id: $queue->id,
        employee_id: $employee->id,
        evaluator_id: $user->id,
        call_record_id: $call->id,
        scores: [['criteria_version_id' => $version->id, 'respuesta' => 'cumple']],
    );

    return [$call, $dto];
}

it('impide dos evaluaciones activas para la misma interaccion', function () {
    [, $dto] = duplicateEvaluationFixture();

    app(StoreEvaluationAction::class)->execute($dto);

    app(StoreEvaluationAction::class)->execute($dto);
})->throws(EvaluationAlreadyExistsException::class);

it('permite evaluar de nuevo una interaccion cuya evaluacion fue anulada', function () {
    [$call, $dto] = duplicateEvaluationFixture();

    $first = app(StoreEvaluationAction::class)->execute($dto);

    $first->update(['status' => EvaluationStatus::Voided]);

    $second = app(StoreEvaluationAction::class)->execute($dto);

    expect(Evaluation::where('call_record_id', $call->id)->count())->toBe(2)
        ->and($second->call_record_id)->toBe($call->id);
});
