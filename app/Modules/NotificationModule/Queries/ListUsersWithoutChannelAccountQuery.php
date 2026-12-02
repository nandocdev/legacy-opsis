<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Queries;

use App\Modules\CoreModule\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ListUsersWithoutChannelAccountQuery
{
    public function execute(string $channel = 'webex', string $search = '', int $perPage = 15): LengthAwarePaginator
    {
        Gate::authorize('admin.system');
        $search = trim($search);

        return User::query()
            ->select(['id', 'name', 'email'])
            ->whereNotExists(function ($q) use ($channel) {
                $q->select(DB::raw(1))
                    ->from('notification_channel_accounts')
                    ->whereColumn('notification_channel_accounts.user_id', 'users.id')
                    ->where('channel', $channel)
                    ->where('is_active', true);
            })
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(fn ($inner) => $inner->where('name', 'ilike', $like)->orWhere('email', 'ilike', $like));
            })
            ->orderBy('name')
            ->paginate($perPage);
    }
}
