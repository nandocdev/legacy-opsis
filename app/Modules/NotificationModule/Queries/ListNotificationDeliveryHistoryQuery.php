<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Queries;

use App\Modules\NotificationModule\DTOs\NotificationDeliveryHistoryFiltersDTO;
use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class ListNotificationDeliveryHistoryQuery
{
    public function execute(NotificationDeliveryHistoryFiltersDTO $filters): LengthAwarePaginator
    {
        Gate::authorize('admin.system');

        return $this->baseQuery($filters)
            ->with([
                'recipients:id,notification_log_id,user_id',
                'recipients.user:id,name,email',
                'recipients.deliveries:id,notification_log_recipient_id,channel,status',
            ])
            ->withCount('recipients')
            ->orderByDesc('id')
            ->paginate($filters->perPage);
    }

    /**
     * @return array{notifications:int,deliveries:int,pending:int,delivered:int,failed:int,skipped:int,cancelled:int}
     */
    public function indicators(NotificationDeliveryHistoryFiltersDTO $filters): array
    {
        Gate::authorize('admin.system');
        $notifications = (clone $this->baseQuery($filters))->count();

        $deliveryBase = NotificationLogDelivery::query()
            ->whereHas('recipient.notificationLog', fn (Builder $q) => $this->applyFilters($q, $filters));

        if ($filters->channel !== null && $filters->channel !== '') {
            $deliveryBase->where('channel', $filters->channel);
        }
        if ($filters->deliveryStatus !== null && $filters->deliveryStatus !== '') {
            $statuses = $filters->deliveryStatus === 'pending' ? ['pending', 'sending'] : [$filters->deliveryStatus];
            $deliveryBase->whereIn('status', $statuses);
        }

        $counts = (clone $deliveryBase)
            ->selectRaw('count(*) as total')
            ->selectRaw("count(*) filter (where status = 'pending') as pending")
            ->selectRaw("count(*) filter (where status = 'sending') as sending")
            ->selectRaw("count(*) filter (where status = 'delivered') as delivered")
            ->selectRaw("count(*) filter (where status = 'failed') as failed")
            ->selectRaw("count(*) filter (where status = 'skipped') as skipped")
            ->selectRaw("count(*) filter (where status = 'cancelled') as cancelled")
            ->first();

        return [
            'notifications' => $notifications,
            'deliveries' => (int) ($counts->total ?? 0),
            'pending' => (int) ($counts->pending ?? 0) + (int) ($counts->sending ?? 0),
            'delivered' => (int) ($counts->delivered ?? 0),
            'failed' => (int) ($counts->failed ?? 0),
            'skipped' => (int) ($counts->skipped ?? 0),
            'cancelled' => (int) ($counts->cancelled ?? 0),
        ];
    }

    private function baseQuery(NotificationDeliveryHistoryFiltersDTO $filters): Builder
    {
        $query = NotificationLog::query();
        $this->applyFilters($query, $filters);

        return $query;
    }

    private function applyFilters(Builder $query, NotificationDeliveryHistoryFiltersDTO $filters): void
    {
        $query
            ->when($filters->type, fn (Builder $q, $v) => $q->where('type', $v))
            ->when($filters->severity, fn (Builder $q, $v) => $q->where('severity', $v))
            ->when($filters->from, fn (Builder $q, $v) => $q->where('created_at', '>=', $v))
            ->when($filters->to, fn (Builder $q, $v) => $q->where('created_at', '<=', $v))
            ->when($filters->recipient, function (Builder $q, $v) {
                $like = '%'.trim($v).'%';
                $q->whereHas('recipients.user', fn (Builder $u) => $u->where('name', 'ilike', $like)->orWhere('email', 'ilike', $like));
            })
            ->when($filters->channel || $filters->deliveryStatus, function (Builder $q) use ($filters) {
                $q->whereHas('recipients.deliveries', function (Builder $d) use ($filters) {
                    $d->when($filters->channel, fn (Builder $q2, $v) => $q2->where('channel', $v))
                        ->when($filters->deliveryStatus, function (Builder $q2, $v) {
                            $statuses = $v === 'pending' ? ['pending', 'sending'] : [$v];
                            $q2->whereIn('status', $statuses);
                        });
                });
            });
    }
}
