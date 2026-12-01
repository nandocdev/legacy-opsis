<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Actions;

use App\Modules\NotificationModule\DTOs\CreateNotificationLogDTO;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\DTOs\RegisterNotificationResult;
use App\Modules\NotificationModule\Services\RecipientResolver;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

// NTF-010: Punto de entrada único de la orquestación. Coordina sin duplicar:
// valida → registra el log (NTF-008) → resuelve (NTF-009) → registra destinatarios
// y entregas (NTF-008). Todo en una transacción exterior; termina con registros
// persistidos. No envía mensajes ni despacha nada.
final class RegisterNotificationAction
{
    private const SEVERITIES = ['info', 'warning', 'critical'];

    public function __construct(
        private readonly CreateNotificationLogAction $createLog,
        private readonly CreateNotificationLogRecipientsAction $createRecipients,
        private readonly CreateNotificationLogDeliveriesAction $createDeliveries,
        private readonly RecipientResolver $resolver,
    ) {}

    public function execute(RegisterNotificationRequest $request): RegisterNotificationResult
    {
        $this->validate($request);

        return DB::transaction(function () use ($request) {
            $log = $this->createLog->execute(new CreateNotificationLogDTO(
                type: $request->type,
                sourceModule: $request->sourceModule,
                eventType: $request->eventType,
                eventKey: $request->eventKey,
                eventId: $request->eventId,
                context: $request->context,
                severity: $request->severity,
                occurredAt: $request->occurredAt,
            ));

            $users = $this->resolver->resolve($request->references);

            // Sin destinatarios: se conserva el log como traza del hecho, sin fallback.
            $recipients = $users->isEmpty()
                ? $log->recipients()->get()
                : $this->createRecipients->execute($log, $users->pluck('id')->all());

            $deliveries = new Collection(
                $recipients->flatMap(
                    fn ($recipient) => $this->createDeliveries->execute($recipient, $request->channels)
                )->all()
            );

            return new RegisterNotificationResult($log, $recipients, $deliveries);
        });
    }

    private function validate(RegisterNotificationRequest $request): void
    {
        if (trim($request->eventKey) === '') {
            throw new InvalidArgumentException('eventKey es obligatorio.');
        }

        if (! in_array($request->severity, self::SEVERITIES, true)) {
            throw new InvalidArgumentException("Severidad inválida: {$request->severity}.");
        }

        foreach ($request->channels as $channel) {
            if (! is_string($channel) || trim($channel) === '') {
                throw new InvalidArgumentException('Cada canal debe ser un nombre no vacío.');
            }
        }
    }
}
