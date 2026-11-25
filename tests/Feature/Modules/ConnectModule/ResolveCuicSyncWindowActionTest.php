<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Actions\ResolveCuicSyncWindowAction;
use App\Modules\ConnectModule\Models\SyncCheckpoint;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config()->set('contact-center.cuic.sync.overlap_minutes', 5);
    config()->set('contact-center.cuic.sync.max_backfill_minutes', 1440);
    config()->set('contact-center.cuic.sync.default_window_minutes', 60);

    $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00:00'));
});

it('usa la ventana por defecto cuando no existe checkpoint', function () {
    $window = app(ResolveCuicSyncWindowAction::class)->execute();

    expect($window->start->toDateTimeString())->toBe('2026-11-25 11:00:00')
        ->and($window->end->toDateTimeString())->toBe('2026-11-25 12:00:00')
        ->and($window->explicit)->toBeFalse()
        ->and($window->clamped)->toBeFalse();
});

it('aplica el solapamiento de seguridad al cursor persistido', function () {
    SyncCheckpoint::create([
        'source' => SyncCheckpoint::CUIC_ETL,
        'cursor_at' => CarbonImmutable::parse('2026-11-25 11:30:00'),
    ]);

    $window = app(ResolveCuicSyncWindowAction::class)->execute();

    expect($window->start->toDateTimeString())->toBe('2026-11-25 11:25:00')
        ->and($window->clamped)->toBeFalse();
});

it('recorta la ventana cuando el cursor excede el backfill máximo', function () {
    SyncCheckpoint::create([
        'source' => SyncCheckpoint::CUIC_ETL,
        'cursor_at' => CarbonImmutable::parse('2026-11-20 08:00:00'),
    ]);

    $window = app(ResolveCuicSyncWindowAction::class)->execute();

    expect($window->start->toDateTimeString())->toBe('2026-11-24 12:00:00')
        ->and($window->clamped)->toBeTrue();
});

it('usa el rango explícito sin depender del checkpoint', function () {
    $window = app(ResolveCuicSyncWindowAction::class)->execute(
        CarbonImmutable::parse('2026-11-24 08:00:00'),
        CarbonImmutable::parse('2026-11-24 09:00:00'),
    );

    expect($window->start->toDateTimeString())->toBe('2026-11-24 08:00:00')
        ->and($window->end->toDateTimeString())->toBe('2026-11-24 09:00:00')
        ->and($window->explicit)->toBeTrue();
});

it('rechaza rangos con un solo extremo', function () {
    expect(fn () => app(ResolveCuicSyncWindowAction::class)->execute(
        CarbonImmutable::parse('2026-11-24 08:00:00')
    ))->toThrow(InvalidArgumentException::class, '--from y --to');
});
