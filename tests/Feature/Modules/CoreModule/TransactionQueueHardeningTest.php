<?php

declare(strict_types=1);

use App\Modules\AuditModule\Listeners\AuditLeaveRequestCreatedListener;
use App\Modules\CoreModule\Actions\Fortify\ResetUserPassword;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Notifications\PasswordChangedNotification;
use App\Modules\OperationsModule\Listeners\SendAttendanceIncidentNotification;
use Illuminate\Support\Facades\Notification;

it('configura after_commit por defecto en conexiones persistentes de cola', function () {
    expect(config('queue.connections.database.after_commit'))->toBeTrue()
        ->and(config('queue.connections.redis.after_commit'))->toBeTrue()
        ->and(config('queue.connections.sqs.after_commit'))->toBeTrue()
        ->and(config('queue.connections.beanstalkd.after_commit'))->toBeTrue();
});

it('marca listeners ShouldQueue para despacho posterior al commit', function () {
    expect((new SendAttendanceIncidentNotification)->afterCommit)->toBeTrue()
        ->and((new AuditLeaveRequestCreatedListener)->afterCommit)->toBeTrue();
});

it('reinicia contraseña en transacción y notifica después del commit lógico', function () {
    Notification::fake();

    $user = User::factory()->create(['password' => 'OldPass123!']);

    app(ResetUserPassword::class)->reset($user, [
        'password' => 'N3wAcc3ss!',
        'password_confirmation' => 'N3wAcc3ss!',
    ]);

    $user->refresh();

    expect(password_verify('N3wAcc3ss!', $user->password))->toBeTrue()
        ->and($user->force_password_change)->toBeFalse();

    Notification::assertSentTo($user, PasswordChangedNotification::class);
});
