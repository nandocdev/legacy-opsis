<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\AnalyticsModule;

use App\Modules\AnalyticsModule\Jobs\RefreshDataMartJob;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    // El ETL trunca y repuebla las dimensiones; aislamos el ruido de logs.
    Log::spy();
});

it('refreshes dim_team with supervisor name without lazy loading violations', function () {
    // supervisor_id referencia a users.id (esquema institucional).
    $supervisor = User::factory()->create(['name' => 'Laura García']);

    Team::create([
        'name' => 'Soporte N2',
        'supervisor_id' => $supervisor->id,
        'is_active' => true,
    ]);

    (new RefreshDataMartJob)->handle();

    $row = DB::table('dim_team')->where('name', 'Soporte N2')->first();

    expect($row)->not->toBeNull()
        ->and($row->supervisor_id)->toBe($supervisor->id)
        ->and($row->supervisor_name)->toBe('Laura García');
});

it('inserta fact_quality usando el ulid de la evaluacion y su score final', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create();
    $queue = CallQueue::create([
        'name' => 'CSQ_TEST_FACT_QUALITY',
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $evaluation = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $user->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 65,
        'score_base' => 80,
        'score_final' => 65,
        'max_score_applicable' => 100,
        'status' => 'completed',
    ]);

    (new RefreshDataMartJob)->handle();

    $row = DB::table('fact_quality')
        ->where('source_evaluation_id', $evaluation->id)
        ->first();

    expect($row)->not->toBeNull()
        ->and((int) $row->score)->toBe(65)
        ->and((int) $row->max_score)->toBe(100)
        ->and((float) $row->score_pct)->toBe(65.0);
});
