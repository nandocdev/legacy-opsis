<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Jobs;

use App\Modules\NotificationModule\DTOs\ChannelDeliveryContext;
use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use App\Modules\NotificationModule\Queries\GetNotificationChannelAccountsQuery;
use App\Modules\NotificationModule\Services\NotificationActivationPolicy;
use App\Modules\NotificationModule\Services\NotificationChannelRegistry;
use App\Modules\NotificationModule\Services\NotificationErrorSanitizer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

// NTF-011: Procesa UNA entrega por ID. Reclamo condicional (pending→sending) como
// única guarda de concurrencia; el estado se relee siempre de BD. Un Job = un intento:
// `$tries=1` y los reintentos los reencola el dispatcher (contador único, sin dobles).
// Estados del esquema: processing→`sending`, sent→`delivered` (sin cambio de esquema).
class ProcessNotificationDeliveryJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public int $deliveryId)
    {
        $this->afterCommit = true;
        $this->timeout = (int) config('notifications.delivery.job_timeout_seconds', 120);
        $this->onConnection(config('notifications.queue.connection') ?? config('queue.default'));
        $this->onQueue((string) config('notifications.queue.name', 'notifications'));
    }

    public function uniqueId(): string
    {
        return "notification-delivery-{$this->deliveryId}";
    }

    public function uniqueFor(): int
    {
        return (int) config('notifications.delivery.processing_timeout_seconds', 900);
    }

    public function handle(NotificationChannelRegistry $registry, NotificationActivationPolicy $policy): void
    {
        $delivery = NotificationLogDelivery::query()->find($this->deliveryId);

        if ($delivery === null || ! in_array($delivery->status, ['pending', 'sending'], true)) {
            return;
        }

        if (! $policy->canProcessDelivery($delivery->channel)) {
            // Deshabilitación temporal: no consumir intento, no terminalizar.
            if ($delivery->status === 'sending') {
                $this->releaseToPending($delivery, $policy->disabledReason($delivery->channel));
            }

            return;
        }

        if (! $this->claim()) {
            return;
        }

        /** @var NotificationLogDelivery $delivery */
        $delivery = NotificationLogDelivery::query()->with('recipient.user', 'recipient.notificationLog')->findOrFail($this->deliveryId);

        if (! $policy->canProcessDelivery($delivery->channel)) {
            $this->releaseToPending($delivery, $policy->disabledReason($delivery->channel));

            return;
        }

        $adapter = $registry->resolve($delivery->channel);

        if ($adapter === null) {
            $this->finishFailed($delivery, "unknown-channel: {$delivery->channel}");

            return;
        }

        $account = null;

        if ($adapter->requiresLinkedAccount()) {
            $account = (new GetNotificationChannelAccountsQuery)->execute(
                $delivery->recipient->user_id, $delivery->channel, true,
            )->firstWhere('is_verified', true);

            if ($account === null) {
                $this->finishSkipped($delivery, 'no-linked-account');

                return;
            }
        }

        $result = $adapter->send(new ChannelDeliveryContext(
            deliveryId: $delivery->id,
            channel: $delivery->channel,
            userId: $delivery->recipient->user_id,
            externalUserId: $account?->external_user_id,
            externalEmail: $account?->external_email,
            notificationType: (string) $delivery->recipient->notificationLog->type->value,
            sourceModule: $delivery->recipient->notificationLog->source_module,
            severity: $delivery->recipient->notificationLog->severity,
            context: $delivery->recipient->notificationLog->context ?? [],
            occurredAt: $delivery->recipient->notificationLog->occurred_at?->toIso8601String(),
        ));

        if ($result->ok) {
            $this->finishDelivered($delivery, $result->externalMessageId, $result->response);

            return;
        }

        if (! $result->retryable || $delivery->attempts >= $this->maxAttempts()) {
            $this->finishFailed($delivery, $result->error ?? 'unknown-error');

            return;
        }

        $this->scheduleRetry($delivery, $result->error ?? 'unknown-error', $result->retryAfterSeconds);
    }

    // Reclamo atómico: solo una fila pending la gana. Devuelve false si otro worker
    // la tomó, si ya es terminal o si no existe.
    private function claim(): bool
    {
        return DB::transaction(fn () => NotificationLogDelivery::query()
            ->where('id', $this->deliveryId)
            ->where('status', 'pending')
            ->update([
                'status' => 'sending',
                'attempts' => DB::raw('attempts + 1'),
                'next_retry_at' => null,
                'updated_at' => now(),
            ])) === 1;
    }

    private function finishDelivered(NotificationLogDelivery $delivery, ?string $externalId, array $response): void
    {
        DB::transaction(function () use ($delivery, $externalId, $response) {
            $delivery->update([
                'status' => 'delivered',
                'sent_at' => now(),
                'delivered_at' => now(),
                'external_message_id' => $externalId,
                'last_error' => null,
                'response' => $response === [] ? null : $response,
            ]);

            $this->advanceParents($delivery);
        });
    }

    private function finishFailed(NotificationLogDelivery $delivery, string $error): void
    {
        DB::transaction(function () use ($delivery, $error) {
            $delivery->update([
                'status' => 'failed',
                'failed_at' => now(),
                'last_error' => $this->sanitizeError($error),
            ]);

            $this->advanceParents($delivery);
        });
    }

    private function finishSkipped(NotificationLogDelivery $delivery, string $reason): void
    {
        DB::transaction(function () use ($delivery, $reason) {
            $delivery->update([
                'status' => 'skipped',
                'last_error' => $this->sanitizeError($reason),
            ]);

            $this->advanceParents($delivery);
        });
    }

    private function scheduleRetry(NotificationLogDelivery $delivery, string $error, ?int $preferredDelaySeconds = null): void
    {
        $delay = $this->resolveRetryDelay($delivery->attempts, $preferredDelaySeconds);

        DB::transaction(fn () => $delivery->update([
            'status' => 'pending',
            'next_retry_at' => now()->addSeconds($delay),
            'last_error' => $this->sanitizeError($error),
        ]));
    }

    private function resolveRetryDelay(int $attempts, ?int $preferredDelaySeconds): int
    {
        $max = $this->backoffMax();

        if (is_int($preferredDelaySeconds) && $preferredDelaySeconds > 0) {
            return min($preferredDelaySeconds, $max);
        }

        return min(
            $this->backoffBase() * 2 ** max($attempts - 1, 0),
            $max,
        );
    }

    // Deshabilitación temporal: devuelve a pending sin quemar el intento de claim.
    private function releaseToPending(NotificationLogDelivery $delivery, string $reason): void
    {
        DB::transaction(fn () => NotificationLogDelivery::query()
            ->where('id', $delivery->id)
            ->where('status', 'sending')
            ->update([
                'status' => 'pending',
                'attempts' => DB::raw('CASE WHEN attempts > 0 THEN attempts - 1 ELSE 0 END'),
                'next_retry_at' => null,
                'last_error' => $this->sanitizeError($reason),
                'updated_at' => now(),
            ]));
    }

    private function sanitizeError(?string $error): ?string
    {
        return NotificationErrorSanitizer::sanitize($error);
    }

    // Marca recipient/log como processed cuando todos sus hijos están terminales.
    // Lock ordenado recipient → log para serializar promociones concurrentes y evitar
    // lost-updates bajo READ COMMITTED. Idempotente: seguro ante ejecuciones repetidas.
    private function advanceParents(NotificationLogDelivery $delivery): void
    {
        /** @var NotificationLogRecipient $recipient */
        $recipient = NotificationLogRecipient::query()
            ->whereKey($delivery->notification_log_recipient_id)
            ->lockForUpdate()
            ->firstOrFail();

        $openDeliveries = $recipient->deliveries()
            ->whereNotIn('status', ['delivered', 'failed', 'skipped', 'cancelled'])
            ->count();

        if ($openDeliveries === 0 && $recipient->status !== 'processed' && $recipient->status !== 'cancelled') {
            $recipient->update(['status' => 'processed', 'processed_at' => now()]);
            $recipient->status = 'processed';
        }

        /** @var NotificationLog $log */
        $log = NotificationLog::query()
            ->whereKey($recipient->notification_log_id)
            ->lockForUpdate()
            ->firstOrFail();

        $openRecipients = $log->recipients()
            ->whereNotIn('status', ['processed', 'cancelled'])
            ->count();

        if ($openRecipients === 0 && ! in_array($log->status, ['processed', 'cancelled'], true)) {
            $log->update(['status' => 'processed']);
        }
    }

    private function maxAttempts(): int
    {
        return (int) config('notifications.delivery.max_attempts', 5);
    }

    private function backoffBase(): int
    {
        return (int) config('notifications.delivery.backoff_base_seconds', 60);
    }

    private function backoffMax(): int
    {
        return (int) config('notifications.delivery.backoff_max_seconds', 3600);
    }
}
