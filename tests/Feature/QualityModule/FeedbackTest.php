<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\StoreFeedbackAction;
use App\Modules\QualityModule\DTOs\CreateFeedbackDTO;
use App\Modules\QualityModule\Events\FeedbackAdded;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Support\Facades\Event;

it('adds feedback to an evaluation', function () {
    Event::fake();

    $user = User::factory()->create();
    $user->givePermissionTo('quality.feedback.create');
    $employee = Employee::factory()->create();
    $queue = CallQueue::create(['name' => 'FDB', 'is_active' => true, 'is_quality_evaluable' => true]);

    $evaluation = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $user->id,
        'dtcall' => now()->toDateString(),
        'tmcall' => now()->toTimeString(),
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 100,
        'status' => 'completed',
    ]);

    $dto = new CreateFeedbackDTO(
        evaluation_id: $evaluation->id,
        obsfeed: 'Good job',
        created_by: $user->id
    );

    $action = app(StoreFeedbackAction::class);
    $feedback = $action->execute($dto);

    expect($feedback->obsfeed)->toBe('Good job')
        ->and($evaluation->fresh()->status->value)->toBe('completed')
        ->and($evaluation->fresh()->feedback_status->value)->toBe('delivered');

    $this->assertDatabaseHas('quality_feedback', [
        'id' => $feedback->id,
        'evaluation_id' => $evaluation->id,
    ]);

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

    Event::assertDispatched(FeedbackAdded::class);
});
