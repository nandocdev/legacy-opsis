<?php

declare(strict_types=1);

use App\Shared\DTOs\Operations\AgentStateBreakdownDTO;
use App\Shared\Support\Metrics\OperatorDayMetrics;

test('composes the canonical daily KPIs from the state breakdown', function () {
    $breakdown = new AgentStateBreakdownDTO(
        talkSeconds: 1800,
        readySeconds: 3600,
        acwSeconds: 600,
        notReadySeconds: 900,
        lunchSeconds: 1800,
        breakSeconds: 600,
        offlineSeconds: 5100,
    );

    $metrics = OperatorDayMetrics::calculate($breakdown, 2, 300, 30, 90);

    expect($metrics['handling_seconds'])->toBe(420)
        ->and($metrics['aht_seconds'])->toEqualWithDelta(210.0, 0.01)
        ->and($metrics['occupancy_pct'])->toEqualWithDelta(40.0, 0.01)
        ->and($metrics['productivity_pct'])->toEqualWithDelta(25.81, 0.01);
});

test('returns an undefined AHT instead of zero when there are no handled calls', function () {
    $metrics = OperatorDayMetrics::calculate(new AgentStateBreakdownDTO, 0, 0, 0, 0);

    expect($metrics['aht_seconds'])->toBeNull()
        ->and($metrics['occupancy_pct'])->toBe(0.0)
        ->and($metrics['productivity_pct'])->toBe(0.0);
});
