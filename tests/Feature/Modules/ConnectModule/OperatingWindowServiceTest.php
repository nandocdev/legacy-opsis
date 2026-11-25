<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Services\OperatingWindowService;
use Carbon\CarbonImmutable;

it('detecta solapamiento con la ventana ETL', function (string $start, string $end, bool $expected) {
    config()->set('contact-center.operating_window.etl.start_hour', 5);
    config()->set('contact-center.operating_window.etl.end_hour', 18);

    $service = new OperatingWindowService;

    expect($service->overlaps(
        CarbonImmutable::parse($start),
        CarbonImmutable::parse($end),
        OperatingWindowService::ETL
    ))->toBe($expected);
})->with([
    'madrugada' => ['2026-11-25 03:00:00', '2026-11-25 04:00:00', false],
    'cruza apertura' => ['2026-11-25 04:00:00', '2026-11-25 05:30:00', true],
    'dentro' => ['2026-11-25 10:00:00', '2026-11-25 11:00:00', true],
    'cruza cierre' => ['2026-11-25 17:30:00', '2026-11-25 18:30:00', true],
    'después del cierre' => ['2026-11-25 18:00:00', '2026-11-25 20:00:00', false],
]);

it('evalúa la hora de la ventana realtime', function (string $at, bool $expected) {
    config()->set('contact-center.operating_window.realtime.start_hour', 5);
    config()->set('contact-center.operating_window.realtime.end_hour', 19);

    $service = new OperatingWindowService;

    expect($service->isOpen(CarbonImmutable::parse($at), OperatingWindowService::REALTIME))->toBe($expected);
})->with([
    'antes de apertura' => ['2026-11-25 04:59:00', false],
    'apertura' => ['2026-11-25 05:00:00', true],
    'última hora' => ['2026-11-25 19:59:00', true],
    'después' => ['2026-11-25 20:00:00', false],
]);
