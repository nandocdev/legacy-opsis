<?php

declare(strict_types=1);

use App\Http\Middleware\EnsurePasswordChange;
use App\Http\Middleware\InjectMenuData;
use App\Modules\ConnectModule\Http\Middleware\VerifyCiscoWebhook;
use App\Modules\CoreModule\Http\Middleware\CheckMaintenanceMode;
use App\Shared\Http\Middleware\EnsureTwoFactor;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToGroup('web', CheckMaintenanceMode::class);
        $middleware->appendToGroup('web', EnsurePasswordChange::class);
        $middleware->appendToGroup('web', EnsureTwoFactor::class);
        $middleware->appendToGroup('web', InjectMenuData::class);

        $middleware->alias([
            'permission' => PermissionMiddleware::class,
            'role' => RoleMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'force.password' => ForcePasswordChange::class,
            'ensure.2fa' => EnsureTwoFactor::class,
            'cisco.webhook' => VerifyCiscoWebhook::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (PostTooLargeException $e, $request) {
            if ($request->expectsJson() || $request->header('X-Livewire')) {
                return response()->json([
                    'message' => 'El archivo es demasiado grande para el servidor (Límite post_max_size excedido).',
                ], 413);
            }

            return back()->withErrors(['uploads' => 'El archivo es demasiado grande para el servidor.']);
        });
    })->create();
