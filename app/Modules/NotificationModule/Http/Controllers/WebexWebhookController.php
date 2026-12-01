<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Http\Controllers;

use App\Modules\NotificationModule\Services\WebexLinkWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// NTF-019: Webhook entrante del bot Webex. Público pero fail-closed: sin secreto
// configurado o sin secreto válido se rechaza todo. Sin sesión, sin CSRF (ruta
// fuera del grupo web), con throttle. El payload nunca es autoridad de identidad.
class WebexWebhookController
{
    public function __invoke(Request $request, WebexLinkWebhookService $service): JsonResponse
    {
        if (strlen($request->getContent()) > (int) config('notifications.linking.webhook_max_bytes', 65536)) {
            return response()->json(['message' => 'Payload demasiado grande.'], 413);
        }

        $payload = $request->json()->all();

        if (! is_array($payload)) {
            return response()->json(['message' => 'Payload inválido.'], 422);
        }

        $configured = (string) config('services.webex.webhook_secret', '');

        if ($configured === '' || ! hash_equals($configured, (string) ($payload['secret'] ?? ''))) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        $outcome = $service->handle($payload);

        return match ($outcome) {
            'invalid-payload' => response()->json(['message' => 'Payload inválido.'], 422),
            'fetch-failed' => response()->json(['message' => 'Fallo temporal consultando a Webex.'], 502),
            default => response()->json(['message' => 'OK', 'outcome' => $outcome]),
        };
    }
}
