<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Actions;

use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use App\Modules\NotificationModule\Models\NotificationLinkChallenge;
use Illuminate\Support\Facades\DB;

// NTF-019: Desvincula la cuenta del propio usuario (el userId lo provee la sesión,
// nunca un parámetro manipulable). Lógico: conserva historial + revoca desafíos.
final class UnlinkWebexAccountAction
{
    public function execute(int $userId, string $channel = 'webex'): bool
    {
        if (auth()->check() && auth()->id() !== $userId) {
            abort(403, 'No autorizado.');
        }

        return DB::transaction(function () use ($userId, $channel) {
            $accounts = NotificationChannelAccount::query()
                ->where('user_id', $userId)
                ->where('channel', $channel)
                ->where('is_active', true)
                ->update(['is_active' => false, 'unlinked_at' => now()]);

            NotificationLinkChallenge::query()
                ->where('user_id', $userId)
                ->where('channel', $channel)
                ->whereNull('consumed_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            return $accounts > 0;
        });
    }
}
