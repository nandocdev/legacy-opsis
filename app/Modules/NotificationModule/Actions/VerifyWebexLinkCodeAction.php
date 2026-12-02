<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Actions;

use App\Modules\NotificationModule\Exceptions\WebexLinkException;
use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use App\Modules\NotificationModule\Models\NotificationLinkChallenge;
use Illuminate\Support\Facades\DB;

// NTF-019: Verifica un código contra los desafíos pendientes y persiste la asociación.
// La identidad externa (personId) la provee el servidor tras consultar la API de Webex,
// nunca el navegador. Todo es atómico: consumo condicional + UK parcial como backstop.
final class VerifyWebexLinkCodeAction
{
    public function execute(string $code, string $personId, ?string $personEmail, string $channel = 'webex'): NotificationChannelAccount
    {
        $normalized = strtoupper(trim($code));

        if ($normalized === '') {
            throw WebexLinkException::invalidCode();
        }

        $hash = hash('sha256', $normalized);

        $challenge = NotificationLinkChallenge::query()
            ->where('channel', $channel)
            ->where('code_hash', $hash)
            ->whereNull('consumed_at')
            ->whereNull('revoked_at')
            ->first();

        if ($challenge !== null && ! hash_equals($challenge->code_hash, $hash)) {
            $challenge = null;
        }

        if ($challenge === null) {
            throw WebexLinkException::invalidCode();
        }

        // El intento se cuenta fuera de la transacción de negocio: si el negocio
        // revierte, el conteo persiste (si no, PostgreSQL lo anularía y el límite
        // de intentos jamás se alcanzaría).
        $challenge->increment('attempts');

        return DB::transaction(function () use ($challenge, $personId, $personEmail, $channel) {
            $locked = NotificationLinkChallenge::query()->lockForUpdate()->findOrFail($challenge->id);

            if ($locked->consumed_at !== null || $locked->revoked_at !== null || $locked->expires_at->isPast()) {
                throw WebexLinkException::invalidCode();
            }

            if ($locked->attempts > $locked->max_attempts) {
                throw WebexLinkException::invalidCode();
            }

            $taken = NotificationChannelAccount::query()
                ->where('channel', $channel)
                ->where('external_user_id', $personId)
                ->where('is_active', true)
                ->where('user_id', '!=', $locked->user_id)
                ->exists();

            if ($taken) {
                throw WebexLinkException::alreadyLinked();
            }

            // Consumo de un solo uso: si otra petición ganó la carrera, affected=0.
            $consumed = NotificationLinkChallenge::query()
                ->whereKey($locked->id)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            if ($consumed === 0) {
                throw WebexLinkException::invalidCode();
            }

            $account = NotificationChannelAccount::query()->updateOrCreate(
                [
                    'user_id' => $locked->user_id,
                    'channel' => $channel,
                ],
                [
                    'external_user_id' => $personId,
                    'external_email' => $personEmail,
                    'is_verified' => true,
                    'is_active' => true,
                    'linked_at' => now(),
                    'verified_at' => now(),
                    'unlinked_at' => null,
                ],
            );

            // Higiene: revoca otros desafíos pendientes del mismo usuario+canal.
            NotificationLinkChallenge::query()
                ->where('user_id', $locked->user_id)
                ->where('channel', $channel)
                ->whereNull('consumed_at')
                ->whereNull('revoked_at')
                ->whereKeyNot($locked->id)
                ->update(['revoked_at' => now()]);

            return $account;
        });
    }
}
