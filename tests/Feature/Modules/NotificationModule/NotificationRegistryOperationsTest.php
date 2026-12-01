<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\CreateNotificationLogAction;
use App\Modules\NotificationModule\Actions\RegisterNotificationLogAction;
use App\Modules\NotificationModule\DTOs\CreateNotificationLogDTO;
use App\Modules\NotificationModule\DTOs\NotificationLogFiltersDTO;
use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use App\Modules\NotificationModule\Queries\GetNotificationChannelAccountsQuery;
use App\Modules\NotificationModule\Queries\GetNotificationLogDeliveriesQuery;
use App\Modules\NotificationModule\Queries\GetNotificationLogQuery;
use App\Modules\NotificationModule\Queries\GetNotificationLogRecipientsQuery;
use App\Modules\NotificationModule\Queries\GetNotificationLogsQuery;
use App\Shared\Enums\NotificationType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;

function notificationDto(array $overrides = []): CreateNotificationLogDTO
{
    return CreateNotificationLogDTO::fromArray(array_merge([
        'type' => NotificationType::LeaveRequestCreated->value,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => 'LR-'.uniqid(),
        'context' => ['leave_id' => 1],
    ], $overrides));
}

it('registra log, destinatarios y entregas', function () {
    $users = User::factory()->count(2)->create();

    $log = app(RegisterNotificationLogAction::class)->execute(
        notificationDto(),
        [$users[0]->id, $users[1]->id],
        ['webex'],
    );

    expect(NotificationLog::count())->toBe(1)
        ->and(NotificationLogRecipient::count())->toBe(2)
        ->and(NotificationLogDelivery::count())->toBe(2);
});

it('propaga conflictos de unicidad sin ocultar fallos', function () {
    $user = User::factory()->create();
    $dto = notificationDto(['event_key' => 'LR-dup']);

    app(RegisterNotificationLogAction::class)->execute($dto, [$user->id], ['webex']);

    expect(fn () => app(RegisterNotificationLogAction::class)->execute($dto, [$user->id], ['webex']))
        ->toThrow(QueryException::class);

    expect(NotificationLog::where('event_key', 'LR-dup')->count())->toBe(1);
});

it('revierte todo si falla una parte (sin registros parciales)', function () {
    $user = User::factory()->create();

    // userIds duplicados dentro del mismo lote: el segundo insert viola la UK.
    // (El dedup intra-llamada existe; aquí forzamos el fallo con un log previo.)
    $dto = notificationDto(['event_key' => 'LR-atomic']);
    app(CreateNotificationLogAction::class)->execute($dto);

    $log = NotificationLog::where('event_key', 'LR-atomic')->firstOrFail();
    NotificationLogRecipient::create(['notification_log_id' => $log->id, 'user_id' => $user->id]);

    expect(fn () => app(RegisterNotificationLogAction::class)->execute($dto, [$user->id], ['webex']))
        ->toThrow(QueryException::class);

    // El log preexistente sigue con su único destinatario: nada parcial añadido.
    expect(NotificationLogRecipient::where('notification_log_id', $log->id)->count())->toBe(1)
        ->and(NotificationLogDelivery::count())->toBe(0);
});

it('rechaza destinatarios con referencias inexistentes', function () {
    expect(fn () => NotificationLogRecipient::create(['notification_log_id' => 999999, 'user_id' => 1]))
        ->toThrow(QueryException::class);
});

it('rechaza destinatarios con usuarios inexistentes', function () {
    $log = app(CreateNotificationLogAction::class)->execute(notificationDto());

    expect(fn () => NotificationLogRecipient::create(['notification_log_id' => $log->id, 'user_id' => 999999]))
        ->toThrow(QueryException::class);
});

it('lanza ModelNotFound ante un log inexistente', function () {
    expect(fn () => (new GetNotificationLogQuery)->execute(999999))
        ->toThrow(ModelNotFoundException::class);
});

it('lista con filtros, pagina y evita N+1 en detalle', function () {
    $user = User::factory()->create();

    foreach (['K-1', 'K-2', 'K-3'] as $key) {
        app(RegisterNotificationLogAction::class)->execute(notificationDto(['event_key' => $key]), [$user->id], ['webex']);
    }

    $page = (new GetNotificationLogsQuery)->execute(new NotificationLogFiltersDTO(perPage: 2));

    expect($page->total())->toBe(3)
        ->and($page->perPage())->toBe(2)
        ->and($page->first()->recipients_count)->toBe(1);

    $byUser = (new GetNotificationLogsQuery)->execute(new NotificationLogFiltersDTO(userId: $user->id));
    $byOther = (new GetNotificationLogsQuery)->execute(new NotificationLogFiltersDTO(userId: $user->id + 999999));

    expect($byUser->total())->toBe(3)->and($byOther->total())->toBe(0);

    $log = NotificationLog::where('event_key', 'K-1')->firstOrFail();
    $detail = (new GetNotificationLogQuery)->execute($log->id);

    expect($detail->relationLoaded('recipients'))->toBeTrue()
        ->and($detail->recipients->first()->relationLoaded('user'))->toBeTrue()
        ->and($detail->recipients->first()->relationLoaded('deliveries'))->toBeTrue();

    $recipients = (new GetNotificationLogRecipientsQuery)->execute($log->id);
    $pending = (new GetNotificationLogRecipientsQuery)->execute($log->id, 'processed');

    expect($recipients)->toHaveCount(1)->and($pending)->toHaveCount(0);

    $deliveries = (new GetNotificationLogDeliveriesQuery)->execute($recipients->first()->id, 'webex');

    expect($deliveries)->toHaveCount(1)->and($deliveries->first()->status)->toBe('pending');
});

it('distingue cuentas de canal activas e históricas', function () {
    $user = User::factory()->create();

    $account = NotificationChannelAccount::create([
        'user_id' => $user->id,
        'channel' => 'webex',
        'external_user_id' => 'person-9',
        'is_verified' => true,
    ]);

    $active = (new GetNotificationChannelAccountsQuery)->execute($user->id, 'webex', true);

    expect($active)->toHaveCount(1);

    $account->update(['is_active' => false, 'unlinked_at' => now()]);

    expect((new GetNotificationChannelAccountsQuery)->execute($user->id, 'webex', true))->toHaveCount(0)
        ->and((new GetNotificationChannelAccountsQuery)->execute($user->id, 'webex', false))->toHaveCount(1)
        ->and((new GetNotificationChannelAccountsQuery)->execute($user->id, 'webex'))->toHaveCount(1);
});
