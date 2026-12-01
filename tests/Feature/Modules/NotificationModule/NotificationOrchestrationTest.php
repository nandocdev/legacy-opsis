<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Shared\Enums\NotificationType;
use Illuminate\Database\QueryException;

function orchestrate(array $overrides = []): RegisterNotificationRequest
{
    return RegisterNotificationRequest::fromArray(array_merge([
        'type' => NotificationType::LeaveRequestCreated->value,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => 'ORCH-'.uniqid(),
        'references' => ['userIds' => [], 'employeeIds' => [], 'teamIds' => []],
        'channels' => ['webex'],
    ], $overrides));
}

it('orquesta el flujo completo', function () {
    $user = User::factory()->create();
    $employeeUser = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $employeeUser->id]);
    $supervisor = User::factory()->create();
    $team = Team::factory()->create(['supervisor_id' => $supervisor->id]);

    $result = app(RegisterNotificationAction::class)->execute(orchestrate([
        'references' => ['userIds' => [$user->id], 'employeeIds' => [$employee->id], 'teamIds' => [$team->id]],
        'channels' => ['webex', 'database'],
        'context' => ['leave_id' => 3],
    ]));

    expect($result->log->id)->toBeInt()
        ->and($result->recipientCount())->toBe(3)
        ->and($result->deliveryCount())->toBe(6)
        ->and($result->recipients->pluck('user_id')->sort()->values()->all())
        ->toEqualCanonicalizing([$user->id, $employeeUser->id, $supervisor->id])
        ->and($result->deliveries->pluck('status')->unique()->all())->toBe(['pending'])
        ->and($result->deliveries->pluck('attempts')->unique()->all())->toBe([0])
        ->and(NotificationLog::count())->toBe(1)
        ->and($result->log->context)->toBe(['leave_id' => 3]);
});

it('registra el log sin destinatarios y sin fallback', function () {
    $result = app(RegisterNotificationAction::class)->execute(orchestrate([
        'references' => ['userIds' => [999999]],
    ]));

    expect(NotificationLog::count())->toBe(1)
        ->and($result->recipientCount())->toBe(0)
        ->and($result->deliveryCount())->toBe(0)
        ->and(NotificationLogRecipient::count())->toBe(0);
});

it('excluye inelegibles según el resolver', function () {
    $inactive = User::factory()->create(['is_active' => false]);
    $orphan = Employee::factory()->create(['user_id' => null]);
    $noSupervisor = Team::factory()->create(['supervisor_id' => null]);
    $valid = User::factory()->create();

    $result = app(RegisterNotificationAction::class)->execute(orchestrate([
        'references' => [
            'userIds' => [$inactive->id, $valid->id, $valid->id],
            'employeeIds' => [$orphan->id],
            'teamIds' => [$noSupervisor->id],
        ],
    ]));

    expect($result->recipients->pluck('user_id')->all())->toBe([$valid->id]);
});

it('revierte todo ante un conflicto de unicidad', function () {
    $user = User::factory()->create();

    app(RegisterNotificationAction::class)->execute(orchestrate([
        'event_key' => 'ORCH-dup',
        'references' => ['userIds' => [$user->id]],
    ]));

    expect(fn () => app(RegisterNotificationAction::class)->execute(orchestrate([
        'event_key' => 'ORCH-dup',
        'references' => ['userIds' => [$user->id]],
    ])))->toThrow(QueryException::class);

    expect(NotificationLog::where('event_key', 'ORCH-dup')->count())->toBe(1)
        ->and(NotificationLogRecipient::count())->toBe(1);
});

it('revierte todo si falla el registro de entregas', function () {
    $user = User::factory()->create();

    expect(fn () => app(RegisterNotificationAction::class)->execute(orchestrate([
        'event_key' => 'ORCH-badchan',
        'references' => ['userIds' => [$user->id]],
        'channels' => ['webex', str_repeat('x', 31)],
    ])))->toThrow(QueryException::class);

    expect(NotificationLog::where('event_key', 'ORCH-badchan')->count())->toBe(0)
        ->and(NotificationLogRecipient::count())->toBe(0)
        ->and(NotificationLogDelivery::count())->toBe(0);
});

it('rechaza solicitudes inválidas sin persistir nada', function () {
    $user = User::factory()->create();
    $refs = ['userIds' => [$user->id]];

    expect(fn () => app(RegisterNotificationAction::class)->execute(orchestrate(['event_key' => '  ', 'references' => $refs])))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => app(RegisterNotificationAction::class)->execute(orchestrate(['severity' => 'grave', 'references' => $refs])))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => app(RegisterNotificationAction::class)->execute(orchestrate(['channels' => [''], 'references' => $refs])))
        ->toThrow(InvalidArgumentException::class);

    expect(NotificationLog::count())->toBe(0);
});

it('colapsa canales duplicados', function () {
    $user = User::factory()->create();

    $result = app(RegisterNotificationAction::class)->execute(orchestrate([
        'references' => ['userIds' => [$user->id]],
        'channels' => ['webex', 'webex'],
    ]));

    expect($result->deliveryCount())->toBe(1);
});
