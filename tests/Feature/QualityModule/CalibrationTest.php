<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\StoreCalibrationAction;
use App\Modules\QualityModule\DTOs\CreateCalibrationDTO;
use App\Modules\QualityModule\Events\CalibrationCreated;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Support\Facades\Event;

it('adds calibration to an evaluation and updates the score', function () {
    Event::fake();

    $user = User::factory()->create();
    $user->givePermissionTo('quality.calibrations.create');
    $employee = Employee::factory()->create();
    $queue = CallQueue::create(['name' => 'CAL', 'is_active' => true, 'is_quality_evaluable' => true]);

    $evaluation = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $user->id,
        'dtcall' => now()->toDateString(),
        'tmcall' => now()->toTimeString(),
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 80,
        'status' => 'completed',
    ]);

    $dto = new CreateCalibrationDTO(
        evaluation_id: $evaluation->id,
        score_nuevo: 95,
        created_by: $user->id,
        obs: 'Recalibrated'
    );

    $action = app(StoreCalibrationAction::class);
    $calibration = $action->execute($dto);

    $evaluation->refresh();

    expect($evaluation->score)->toBe(80)
        ->and($evaluation->calibration_status->value)->toBe('agreed')
        ->and($calibration->score_anterior)->toBe(80)
        ->and($calibration->score_nuevo)->toBe(95)
        ->and($calibration->obs)->toBe('Recalibrated');

    $conn = DB::connection();
    $rm = new ReflectionClass($conn);
    $prop = $rm->getProperty('transactionsManager');
    $prop->setAccessible(true);
    $tm = $prop->getValue($conn);
    $rtm = new ReflectionClass($tm);
    $ct = $rtm->getProperty('committedTransactions');
    $ct->setAccessible(true);
    foreach ($ct->getValue($tm) as $tx) {
        $tx->executeCallbacks();
    }

    Event::assertDispatched(CalibrationCreated::class);
});
