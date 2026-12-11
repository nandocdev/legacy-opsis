<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\AnalyticsModule;

use App\Modules\AnalyticsModule\Actions\ReconstructAgentSessionsAction;
use App\Modules\ConnectModule\Models\AgentStateTransition;
use App\Modules\PersonnelModule\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

function seedTransitions(int $employeeId, string $loginId, array $events): void
{
    Employee::factory()->create(['id' => $employeeId]);

    foreach ($events as $event) {
        [$time, $state] = $event;
        AgentStateTransition::create([
            'agent_login_id' => $loginId,
            'employee_id' => $employeeId,
            'transition_time' => CarbonImmutable::parse($time),
            'agent_state' => $state,
            'reason_code' => $event[2] ?? null,
            'duration' => 0,
        ]);
    }
}

test('complete session closes on logout with deltas not duration', function () {
    seedTransitions(91001, 'qa.session.a', [
        ['2026-12-01 08:00:00', 'READY'],
        ['2026-12-01 08:00:06', 'TALKING'],
        ['2026-12-01 08:05:06', 'WORK'],
        ['2026-12-01 08:06:06', 'READY'],
        ['2026-12-01 08:10:00', 'LOGOUT'],
    ]);

    $sessions = app(ReconstructAgentSessionsAction::class)->execute(
        91001,
        CarbonImmutable::parse('2026-12-01 00:00:00'),
        CarbonImmutable::parse('2026-12-01 23:59:59'),
    );

    expect($sessions)->toHaveCount(1)
        ->and($sessions[0]['status'])->toBe('complete')
        ->and($sessions[0]['polls'])->toBe(5)
        ->and($sessions[0]['duration_seconds'])->toBe(600)
        ->and($sessions[0]['states']['TALKING'])->toBe(300)
        ->and($sessions[0]['states']['WORK'])->toBe(60);
});

test('incomplete session without logout stays open-flagged', function () {
    seedTransitions(91002, 'qa.session.b', [
        ['2026-12-01 09:00:00', 'READY'],
        ['2026-12-01 09:00:06', 'TALKING'],
        ['2026-12-01 09:10:06', 'WORK'],
    ]);

    $sessions = app(ReconstructAgentSessionsAction::class)->execute(
        91002,
        CarbonImmutable::parse('2026-12-01 00:00:00'),
        CarbonImmutable::parse('2026-12-01 23:59:59'),
    );

    expect($sessions)->toHaveCount(1)
        ->and($sessions[0]['status'])->toBe('incomplete');
});

test('reconnection after logout opens a second session', function () {
    seedTransitions(91003, 'qa.session.c', [
        ['2026-12-01 08:00:00', 'READY'],
        ['2026-12-01 08:10:00', 'LOGOUT'],
        ['2026-12-01 14:00:00', 'READY'],
        ['2026-12-01 14:10:00', 'LOGOUT'],
    ]);

    $sessions = app(ReconstructAgentSessionsAction::class)->execute(
        91003,
        CarbonImmutable::parse('2026-12-01 00:00:00'),
        CarbonImmutable::parse('2026-12-01 23:59:59'),
    );

    expect($sessions)->toHaveCount(2)
        ->and($sessions[0]['status'])->toBe('complete')
        ->and($sessions[1]['status'])->toBe('complete')
        ->and($sessions[1]['started_at'])->toBe('2026-12-01 14:00:00');
});

test('gap beyond threshold splits session even without logout', function () {
    seedTransitions(91004, 'qa.session.d', [
        ['2026-12-01 08:00:00', 'READY'],
        ['2026-12-01 08:00:06', 'READY'],
        ['2026-12-01 12:00:00', 'READY'],
        ['2026-12-01 12:00:06', 'LOGOUT'],
    ]);

    $sessions = app(ReconstructAgentSessionsAction::class)->execute(
        91004,
        CarbonImmutable::parse('2026-12-01 00:00:00'),
        CarbonImmutable::parse('2026-12-01 23:59:59'),
        900,
    );

    expect($sessions)->toHaveCount(2)
        ->and($sessions[0]['status'])->toBe('incomplete')
        ->and($sessions[1]['status'])->toBe('complete');
});
