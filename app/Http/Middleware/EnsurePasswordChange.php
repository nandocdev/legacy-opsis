<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Shared\Support\LivewireRequestInspector;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChange
{
    /**
     * Componentes Livewire permitidos mientras el cambio de contraseña está pendiente.
     *
     * @var list<string>
     */
    private const ALLOWED_LIVEWIRE_COMPONENTS = [
        'pages::settings.security',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (is_null($user) || ! $user->force_password_change) {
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
                'message' => 'Debes cambiar tu contraseña antes de continuar.',
            ], 403);
        }

        // Assets estáticos de Livewire no modifican estado.
        if ($request->isMethod('GET') && str_starts_with($request->path(), 'livewire-')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Debes cambiar tu contraseña antes de continuar.',
            ], 403);
        }

        return redirect()->route('security.edit');
    }

    /**
     * Determina si la ruta actual está en la lista blanca.
     */
    protected function isAllowedRoute(?string $routeName): bool
    {
        $allowedRoutes = [
            'security.edit',
            'logout',
            'password.confirm',
            'password.confirm.store',
            'password.update',
            'password.request',
            'password.email',
            'password.reset',
            'two-factor.login',
            'two-factor.login.store',
        ];

        return in_array($routeName, $allowedRoutes, true);
    }
}
