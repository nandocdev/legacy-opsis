<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Services;

use App\Modules\NotificationModule\Contracts\NotificationChannelInterface;
use App\Modules\NotificationModule\DTOs\ChannelDeliveryContext;
use App\Modules\NotificationModule\DTOs\ChannelSendResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

// NTF-011: Adaptador Webex. HTTP propio con timeout explícito (WebexService no
// distingue estados de error: NTF-001). Token y endpoint: única fuente
// config/services.php; sin roomId global como fallback para mensajes personales.
final class WebexNotificationChannel implements NotificationChannelInterface
{
    private const API_URL = 'https://webexapis.com/v1/messages';

    public function name(): string
    {
        return 'webex';
    }

    public function requiresLinkedAccount(): bool
    {
        return true;
    }

    public function send(ChannelDeliveryContext $context): ChannelSendResult
    {
        $token = (string) config('services.webex.bot_token', '');

        if ($token === '') {
            return ChannelSendResult::permanent('webex-misconfigured: sin bot_token');
        }

        $destination = $context->externalUserId !== null && $context->externalUserId !== ''
            ? ['toPersonId' => $context->externalUserId]
            : ($context->externalEmail !== null && $context->externalEmail !== ''
                ? ['toPersonEmail' => $context->externalEmail]
                : null);

        if ($destination === null) {
            return ChannelSendResult::permanent('webex-no-destination: cuenta sin identidad externa');
        }

        try {
            $response = Http::withToken($token)
                ->timeout((int) config('notifications.delivery.http_timeout_seconds', 15))
                ->post(self::API_URL, array_merge($destination, [
                    'markdown' => $this->format($context),
                ]));
        } catch (ConnectionException $e) {
            // Timeout / DNS / conexión: resultado incierto (posible at-least-once).
            return ChannelSendResult::retryable('webex-connection: '.$e->getMessage());
        }

        $status = $response->status();
        $body = $response->json() ?? [];

        if ($response->successful()) {
            return ChannelSendResult::success(
                is_string($body['id'] ?? null) ? $body['id'] : null,
                $body,
                $status,
            );
        }

        if ($status === 429 || $status >= 500) {
            return ChannelSendResult::retryable(
                "webex-http-{$status}",
                $status,
                $body,
                $this->parseRetryAfterSeconds($response->header('Retry-After')),
            );
        }

        if (in_array($status, [401, 403], true)) {
            return ChannelSendResult::permanent("webex-auth-{$status}", $status, $body);
        }

        return ChannelSendResult::permanent("webex-http-{$status}", $status, $body);
    }

    private function parseRetryAfterSeconds(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $max = max((int) config('notifications.delivery.backoff_max_seconds', 3600), 1);
        $seconds = null;

        if (is_numeric($value)) {
            $seconds = (int) $value;
        } elseif (is_string($value)) {
            $timestamp = strtotime($value);
            if ($timestamp !== false) {
                $seconds = $timestamp - time();
            }
        }

        if ($seconds === null || $seconds < 0) {
            return null;
        }

        if ($seconds === 0) {
            return null;
        }

        return min($seconds, $max);
    }

    // Formateador MVP: presentación genérica desde el contexto. Plantillas por tipo
    // de notificación corresponden a una fase posterior.
    private function format(ChannelDeliveryContext $context): string
    {
        $lines = ["**OPSIS · {$context->notificationType}**", ''];

        $lines[] = "**Severidad:** {$context->severity}";
        $lines[] = '';

        if ($context->occurredAt !== null) {
            $lines[] = "**Ocurrido:** {$context->occurredAt}";
            $lines[] = '';
        }

        foreach ($context->context as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $lines[] = "* **{$key}:** ".($value ?? '—');
            }
        }

        return trim(implode("\n", $lines));
    }
}
