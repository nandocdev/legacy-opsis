<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Models\Evaluation;

it('vincula una evaluacion con una interaccion real de call_records', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create();
    $queue = CallQueue::create(['name' => 'CSQ_TEST_CALLS', 'is_active' => true, 'is_quality_evaluable' => true]);

    $call = CallRecord::create([
        'cisco_call_id' => 'call-1',
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-0000',
        'ivr_started_at' => now(),
        'employee_id' => $employee->id,
    ]);

    $evaluation = Evaluation::create([
        'queue_id' => $queue->id,
        'call_record_id' => $call->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $user->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 100,
        'status' => 'completed',
    ]);

    $this->assertDatabaseHas('quality_evaluations', [
        'id' => $evaluation->id,
        'call_record_id' => $call->id,
    ]);

    expect($evaluation->fresh()->callRecord?->is($call))->toBeTrue();
});
