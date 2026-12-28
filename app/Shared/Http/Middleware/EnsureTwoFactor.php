<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use App\Shared\Support\LivewireRequestInspector;
use Closure;
use Illuminate\Http\Request;
use Laravel\Fortify\Features;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware transversal: exige 2FA cuando la política está activada
 * (`fortify.enforce_two_factor`) y el usuario aún no lo ha configurado.
 */
final class EnsureTwoFactor
{
    /**
     * @var list<string>
     */
    private const ALLOWED_LIVEWIRE_COMPONENTS = [
        'pages::settings.security',
        'pages::settings.two-factor-setup-modal',
        'pages::settings.two-factor.recovery-codes',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('fortify.enforce_two_factor', false)) {
            return $next($request);
        }

        if (! Features::canManageTwoFactorAuthentication()) {
            return $next($request);
        }

        $user = $request->user();

        if (! $user || $user->hasEnabledTwoFactorAuthentication()) {
            return $next($request);
        }

        $routeName = optional($request->route())->getName();

        if ($this->isAllowedRoute($routeName)) {
            return $next($request);
        }

        if (LivewireRequestInspector::isUpdateRequest($request)) {
            if (LivewireRequestInspector::targetsOnly($request, self::ALLOWED_LIVEWIRE_COMPONENTS)) {
                return $next($request);
            }

            return response()->json([
                'message' => 'Debes configurar la autenticación de dos factores antes de continuar.',
            ], 403);
        }

        if ($request->isMethod('GET') && str_starts_with($request->path(), 'livewire-')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Debes configurar la autenticación de dos factores antes de continuar.',
            ], 403);
        }

        return redirect()->route('security.edit');
    }

    private function isAllowedRoute(?string $routeName): bool
    {
        $allowed = [
            'security.edit',
            'logout',
            'two-factor.login',
            'two-factor.login.store',
            'password.confirm',
            'password.confirm.store',
        ];

        return in_array($routeName, $allowed, true);
    }
}
