<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Support\Facades\Schema;

it('elimina quality_queues y marca call_queues como evaluable', function () {
    expect(Schema::hasTable('quality_queues'))->toBeFalse()
        ->and(Schema::hasColumn('call_queues', 'is_quality_evaluable'))->toBeTrue();
});

it('filtra unicamente colas evaluables por calidad', function () {
    $evaluable = CallQueue::create([
        'name' => 'CSQ_TEST_EVALUABLE',
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    CallQueue::create([
        'name' => 'CSQ_TEST_NO_EVALUABLE',
        'is_active' => true,
        'is_quality_evaluable' => false,
    ]);

    $ids = CallQueue::qualityEvaluable()->pluck('id');

    expect($ids)->toContain($evaluable->id)
        ->and($ids)->not->toContain(CallQueue::where('name', 'CSQ_TEST_NO_EVALUABLE')->value('id'));
});

it('vincula la evaluacion con una cola del contact center', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create();
    $queue = CallQueue::create([
        'name' => 'CSQ_TEST_RELATION',
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $evaluation = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $user->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 100,
        'status' => 'completed',
    ]);

    expect($evaluation->queue)->toBeInstanceOf(CallQueue::class)
        ->and($evaluation->queue->is($queue))->toBeTrue();
});
