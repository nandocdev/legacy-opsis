<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Queries;

use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use Illuminate\Database\Eloquent\Collection;

// NTF-008: Cuentas externas de un usuario. $active=null devuelve activas e
// históricas (desvinculación lógica); con true/false filtra cada grupo.
class GetNotificationChannelAccountsQuery
{
    /**
     * @return Collection<int, NotificationChannelAccount>
     */
    public function execute(int $userId, ?string $channel = null, ?bool $active = null): Collection
    {
        return NotificationChannelAccount::query()
            ->where('user_id', $userId)
            ->when($channel !== null, fn ($q) => $q->where('channel', $channel))
            ->when($active !== null, fn ($q) => $q->where('is_active', $active))
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();
    }
}
