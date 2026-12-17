<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Queries;

use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

class ListNotificationChannelAccountsQuery
{
    /**
     * @param  array{search?:?string,channel?:?string,status?:?string}  $filters
     */
    public function execute(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        Gate::authorize('admin.system');
        $search = trim((string) ($filters['search'] ?? ''));
        $channel = $filters['channel'] ?? null;
        $status = $filters['status'] ?? null;

        return NotificationChannelAccount::query()
            ->with('user:id,name,email')
            ->when($channel, fn ($q) => $q->where('channel', $channel))
            ->when($status === 'verified', fn ($q) => $q->where('is_active', true)->where('is_verified', true))
            ->when($status === 'pending', fn ($q) => $q->where('is_active', true)->where('is_verified', false))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $like = '%'.$search.'%';
                    $inner->where('external_user_id', 'ilike', $like)
                        ->orWhere('external_email', 'ilike', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'ilike', $like)->orWhere('email', 'ilike', $like));
                });
            })
            ->orderByDesc('is_active')
            ->orderByDesc('linked_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
