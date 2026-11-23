<?php

declare(strict_types=1);

use App\Shared\Support\Metrics\AgentStateMetrics;
use Carbon\Carbon;

test('normalizes state values from every cisco source', function () {
    expect(AgentStateMetrics::normalize(' Not Ready '))->toBe('NOT_READY')
        ->and(AgentStateMetrics::normalize('Logged-out'))->toBe('LOGGED_OUT')
        ->and(AgentStateMetrics::normalize('not ready'))->toBe('NOT_READY');
});

test('classifies lunch and break variants without counting them as generic not ready', function () {
    expect(AgentStateMetrics::classify('NOT_READY', 'LUNCH'))->toBe('lunch')
        ->and(AgentStateMetrics::classify('Not Ready', 'Almuerzo'))->toBe('lunch')
        ->and(AgentStateMetrics::classify('NOT_READY_ALMUERZO'))->toBe('lunch')
        ->and(AgentStateMetrics::classify('NOT_READY', 'DESCANSO'))->toBe('break')
        ->and(AgentStateMetrics::classify('NOT READY', 'Break'))->toBe('break')
        ->and(AgentStateMetrics::classify('NOT_READY', 'ASIGNACION ESPECIAL'))->toBe('not_ready');
});

test('classifies productive, available and offline states', function () {
    expect(AgentStateMetrics::classify('TALKING'))->toBe('talk')
        ->and(AgentStateMetrics::classify('READY'))->toBe('ready')
        ->and(AgentStateMetrics::classify('WORK'))->toBe('acw')
        ->and(AgentStateMetrics::classify('ACW'))->toBe('acw')
        ->and(AgentStateMetrics::classify('HOLD'))->toBe('hold')
        ->and(AgentStateMetrics::classify('RESERVED'))->toBe('reserved')
        ->and(AgentStateMetrics::classify('OUTBOUND'))->toBe('outbound')
        ->and(AgentStateMetrics::classify('LOGOUT'))->toBe('offline')
        ->and(AgentStateMetrics::classify('Logged-out'))->toBe('offline')
        ->and(AgentStateMetrics::classify('UNKNOWN'))->toBe('offline');

    expect(AgentStateMetrics::isConnectedState('Not Ready'))->toBeTrue()
        ->and(AgentStateMetrics::isConnectedState('LOGOUT'))->toBeFalse();
});

test('builds a breakdown where every second belongs to exactly one bucket', function () {
    $transitions = collect([
        (object) ['agent_state' => 'READY', 'reason_code' => null, 'duration' => 3600],
        (object) ['agent_state' => 'TALKING', 'reason_code' => null, 'duration' => 1800],
        (object) ['agent_state' => 'WORK', 'reason_code' => null, 'duration' => 600],
        (object) ['agent_state' => 'Not Ready', 'reason_code' => 'Lunch', 'duration' => 1800],
        (object) ['agent_state' => 'NOT_READY', 'reason_code' => 'BREAK', 'duration' => 600],
        (object) ['agent_state' => 'NOT_READY', 'reason_code' => 'ASIGNACION', 'duration' => 900],
        (object) ['agent_state' => 'LOGOUT', 'reason_code' => null, 'duration' => 5400],
    ]);

    $breakdown = AgentStateMetrics::breakdown($transitions);

    expect($breakdown->talkSeconds)->toBe(1800)
        ->and($breakdown->readySeconds)->toBe(3600)
        ->and($breakdown->acwSeconds)->toBe(600)
        ->and($breakdown->lunchSeconds)->toBe(1800)
        ->and($breakdown->breakSeconds)->toBe(600)
        ->and($breakdown->notReadySeconds)->toBe(900)
        ->and($breakdown->offlineSeconds)->toBe(5400)
        ->and($breakdown->totalSeconds())->toBe(14700)
        ->and($breakdown->connectedSeconds())->toBe(9300)
        ->and($breakdown->auxiliarySeconds())->toBe(3300)
        ->and($breakdown->productiveSeconds())->toBe(2400);
});

test('ignores negative durations instead of reducing totals', function () {
    $breakdown = AgentStateMetrics::breakdown(collect([
        (object) ['agent_state' => 'READY', 'reason_code' => null, 'duration' => 600],
        (object) ['agent_state' => 'TALKING', 'reason_code' => null, 'duration' => -120],
    ]));

    expect($breakdown->talkSeconds)->toBe(0)
        ->and($breakdown->readySeconds)->toBe(600)
        ->and($breakdown->totalSeconds())->toBe(600);
});

test('clips durations that cross midnight to the end of the day', function () {
    $breakdown = AgentStateMetrics::breakdown(
        collect([
            (object) [
                'agent_state' => 'TALKING',
                'reason_code' => null,
                'duration' => 1800,
                'transition_time' => '2026-10-05 23:50:00',
            ],
        ]),
        Carbon::parse('2026-10-05'),
    );

    expect($breakdown->talkSeconds)->toBe(600)
        ->and($breakdown->totalSeconds())->toBe(600);
});
