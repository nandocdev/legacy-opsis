<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Actions;

use App\Modules\NotificationModule\DTOs\LinkChallengeResult;
use App\Modules\NotificationModule\Models\NotificationLinkChallenge;
use Illuminate\Support\Facades\DB;

// NTF-019: Genera un desafío de vinculación. Revoca los anteriores del usuario+canal,
// persiste solo el hash SHA-256 y devuelve el código plano una única vez.
final class GenerateWebexLinkChallengeAction
{
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function execute(int $userId, string $channel = 'webex'): LinkChallengeResult
    {
        if (auth()->check() && auth()->id() !== $userId) {
            abort(403, 'No autorizado.');
        }

        return DB::transaction(function () use ($userId, $channel) {
            NotificationLinkChallenge::query()
                ->where('user_id', $userId)
                ->where('channel', $channel)
                ->whereNull('consumed_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            $code = $this->generateCode();

            $challenge = NotificationLinkChallenge::create([
                'user_id' => $userId,
                'channel' => $channel,
                'code_hash' => hash('sha256', $code),
                'expires_at' => now()->addSeconds($this->ttl()),
                'max_attempts' => $this->maxAttempts(),
            ]);

            return new LinkChallengeResult($code, $challenge->expires_at->toIso8601String());
        });
    }

    private function generateCode(): string
    {
        $alphabet = self::ALPHABET;
        $max = strlen($alphabet) - 1;
        $part = static fn (): string => implode('', array_map(
            static fn () => $alphabet[random_int(0, $max)],
            range(1, 4),
        ));

        return "OPSIS-{$part()}-{$part()}";
    }

    private function ttl(): int
    {
        return (int) config('notifications.linking.code_ttl_seconds', 600);
    }

    private function maxAttempts(): int
    {
        return (int) config('notifications.linking.max_attempts', 5);
    }
}
