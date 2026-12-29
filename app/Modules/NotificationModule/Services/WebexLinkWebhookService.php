<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Services;

use App\Modules\ConnectModule\Services\WebexService;
use App\Modules\NotificationModule\Actions\VerifyWebexLinkCodeAction;
use App\Modules\NotificationModule\Exceptions\WebexLinkException;
use App\Modules\NotificationModule\Models\NotificationWebexInboundEvent;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

// NTF-019: Procesa mensajes entrantes del bot. La identidad (personId) siempre viene
// de la API de Webex vía bot token, nunca del payload ni del navegador. Síncrono:
// el volumen es insignificante (un DM por vinculación) y evita infraestructura extra.
final class WebexLinkWebhookService
{
    public function __construct(
        private readonly WebexService $webex,
        private readonly VerifyWebexLinkCodeAction $verify,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(array $payload): string
    {
        if (($payload['resource'] ?? null) !== 'messages' || ($payload['event'] ?? null) !== 'created') {
            return 'ignored';
        }

        $data = $payload['data'] ?? [];

        if (! is_array($data) || ! isset($data['id'], $data['roomId']) || ! is_string($data['id'])) {
            return 'invalid-payload';
        }

        $messageId = $data['id'];

        try {
            NotificationWebexInboundEvent::create(['webex_message_id' => $messageId]);
        } catch (QueryException) {
            return 'duplicate'; // Reintento de Webex: ya procesado o en curso.
        }

        $message = $this->webex->getMessage($messageId);

        if ($message === null) {
            $this->mark($messageId, ['error' => 'fetch-failed']);

            return 'fetch-failed';
        }

        $personId = $message['personId'] ?? null;
        $roomId = $message['roomId'] ?? $data['roomId'];

        if (! is_string($personId) || $personId === '') {
            $this->mark($messageId, ['error' => 'no-sender']);

            return 'ignored';
        }

        $room = $this->webex->getRoom((string) $roomId);

        if ($room === null) {
            $this->mark($messageId, ['error' => 'room-fetch-failed', 'person_id' => $personId]);

            return 'fetch-failed';
        }

        if (($room['type'] ?? null) !== 'direct') {
            $this->mark($messageId, ['person_id' => $personId, 'room_id' => $roomId, 'room_type' => 'group']);

            return 'ignored'; // Solo conversaciones directas con el bot.
        }

        $text = trim((string) ($message['text'] ?? ''));

        if (! $this->looksLikeCode($text)) {
            $this->mark($messageId, ['person_id' => $personId, 'room_id' => $roomId, 'room_type' => 'direct']);

            return 'ignored';
        }

        if ($this->abuseExceeded($personId)) {
            $this->mark($messageId, ['person_id' => $personId, 'error' => 'rate-limited']);

            return 'ignored';
        }

        $personEmail = $message['personEmail'] ?? null;

        try {
            $this->verify->execute($text, $personId, is_string($personEmail) ? $personEmail : null);
        } catch (WebexLinkException $e) {
            $this->mark($messageId, ['person_id' => $personId, 'error' => 'invalid-code']);
            $this->reply($personId, $e->getMessage());

            return 'invalid';
        }

        $this->mark($messageId, [
            'person_id' => $personId,
            'room_id' => $roomId,
            'room_type' => 'direct',
            'code_matched' => true,
        ]);
        $this->reply($personId, '✅ Cuenta vinculada. Ya recibirás tus notificaciones de OPSIS por este medio.');

        return 'linked';
    }

    private function looksLikeCode(string $text): bool
    {
        return (bool) preg_match('/OPSIS-[A-Z0-9]{4}-[A-Z0-9]{4}/i', $text);
    }

    private function abuseExceeded(string $personId): bool
    {
        $max = (int) config('notifications.linking.max_unmatched_per_hour', 20);

        return NotificationWebexInboundEvent::query()
            ->where('person_id', $personId)
            ->where('code_matched', false)
            ->where('created_at', '>=', now()->subHour())
            ->count() >= $max;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function mark(string $messageId, array $attributes): void
    {
        NotificationWebexInboundEvent::query()
            ->where('webex_message_id', $messageId)
            ->update(array_merge(['processed_at' => now()], $attributes));
    }

    private function reply(string $personId, string $markdown): void
    {
        try {
            $this->webex->sendDirect(['toPersonId' => $personId, 'markdown' => $markdown]);
        } catch (\Throwable $e) {
            Log::warning('WebexLinkWebhook: no se pudo responder al usuario.', [
                'error' => NotificationErrorSanitizer::sanitize($e->getMessage()),
            ]);
        }
    }
}
