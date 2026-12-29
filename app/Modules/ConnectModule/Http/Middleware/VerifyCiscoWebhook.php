<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Http\Middleware;

use App\Modules\ConnectModule\Services\CiscoWebhookVerifier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class VerifyCiscoWebhook
{
    public function __construct(
        private readonly CiscoWebhookVerifier $verifier,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->verifier->authorize($request)) {
            return response()->json([
                'message' => 'No autorizado.',
            ], 403);
        }

        return $next($request);
    }
}
