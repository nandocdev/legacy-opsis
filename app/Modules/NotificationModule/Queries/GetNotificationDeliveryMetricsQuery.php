<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Queries;

use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use Illuminate\Support\Facades\DB;

class GetNotificationDeliveryMetricsQuery
{
    /**
     * @param  array<int, int>  $pendingAgeThresholdMinutes
     * @return array<string, mixed>
     */
    public function execute(array $pendingAgeThresholdMinutes = [15, 60]): array
    {
        $processingTimeout = (int) config('notifications.delivery.processing_timeout_seconds', 900);
        $now = now();

        $statusCounts = NotificationLogDelivery::query()
            ->selectRaw('count(*) as total')
            ->selectRaw("sum(case when status = 'pending' then 1 else 0 end) as pending")
            ->selectRaw("sum(case when status = 'sending' then 1 else 0 end) as sending")
            ->selectRaw("sum(case when status = 'delivered' then 1 else 0 end) as delivered")
            ->selectRaw("sum(case when status = 'failed' then 1 else 0 end) as failed")
            ->selectRaw("sum(case when status = 'skipped' then 1 else 0 end) as skipped")
            ->selectRaw("sum(case when status = 'cancelled' then 1 else 0 end) as cancelled")
            ->selectRaw("sum(case when status = 'pending' and (next_retry_at is null or next_retry_at <= ?) then 1 else 0 end) as pending_due", [$now])
            ->selectRaw("sum(case when status = 'sending' and updated_at < ?  then 1 else 0 end) as sending_stale", [$now->copy()->subSeconds($processingTimeout)])
            ->first();

        $age = $this->pendingAgeMetrics($pendingAgeThresholdMinutes);

        $byChannel = NotificationLogDelivery::query()
            ->selectRaw('channel')
            ->selectRaw('count(*) as total')
            ->selectRaw("sum(case when status = 'pending' then 1 else 0 end) as pending")
            ->selectRaw("sum(case when status = 'sending' then 1 else 0 end) as sending")
            ->selectRaw("sum(case when status = 'delivered' then 1 else 0 end) as delivered")
            ->selectRaw("sum(case when status = 'failed' then 1 else 0 end) as failed")
            ->selectRaw("sum(case when status = 'skipped' then 1 else 0 end) as skipped")
            ->selectRaw("sum(case when status = 'cancelled' then 1 else 0 end) as cancelled")
            ->groupBy('channel')
            ->orderBy('channel')
            ->get()
            ->map(fn ($r) => [
                'channel' => (string) $r->channel,
                'total' => (int) $r->total,
                'pending' => (int) $r->pending,
                'sending' => (int) $r->sending,
                'delivered' => (int) $r->delivered,
                'failed' => (int) $r->failed,
                'skipped' => (int) $r->skipped,
                'cancelled' => (int) $r->cancelled,
            ])->all();

        $skippedByReason = $this->skippedByControlledReason();

        return [
            'totals' => [
                'total' => (int) ($statusCounts->total ?? 0),
                'pending' => (int) ($statusCounts->pending ?? 0),
                'sending' => (int) ($statusCounts->sending ?? 0),
                'delivered' => (int) ($statusCounts->delivered ?? 0),
                'failed' => (int) ($statusCounts->failed ?? 0),
                'skipped' => (int) ($statusCounts->skipped ?? 0),
                'cancelled' => (int) ($statusCounts->cancelled ?? 0),
            ],
            'pending' => [
                'total' => (int) ($statusCounts->pending ?? 0),
                'due' => (int) ($statusCounts->pending_due ?? 0),
                'max_age_seconds' => $age['max_age_seconds'],
                'avg_age_seconds' => $age['avg_age_seconds'],
                'over_thresholds' => $age['over_thresholds'],
            ],
            'sending' => [
                'total' => (int) ($statusCounts->sending ?? 0),
                'stale' => (int) ($statusCounts->sending_stale ?? 0),
                'processing_timeout_seconds' => $processingTimeout,
            ],
            'by_channel' => $byChannel,
            'skipped_by_reason' => $skippedByReason,
        ];
    }

    /**
     * Edad/umbrales sobre pendientes accionables (due): next_retry_at null o vencido.
     * No mezcla pendientes futuros programados con backlog vencido.
     *
     * @param  array<int, int>  $thresholdMinutes
     * @return array{max_age_seconds:?int,avg_age_seconds:?int,over_thresholds:array<int,int>}
     */
    private function pendingAgeMetrics(array $thresholdMinutes): array
    {
        $driver = DB::connection()->getDriverName();
        $now = now();

        $ageExpr = match ($driver) {
            'pgsql' => 'EXTRACT(EPOCH FROM (? - created_at))',
            'sqlite' => '(julianday(?) - julianday(created_at)) * 86400',
            default => 'TIMESTAMPDIFF(SECOND, created_at, ?)',
        };

        $selects = "max($ageExpr) as max_age_seconds, avg($ageExpr) as avg_age_seconds";
        $bindings = [$now, $now];

        $overThresholds = [];
        foreach ($thresholdMinutes as $minutes) {
            $minutes = max((int) $minutes, 1);
            $cutoff = $now->copy()->subMinutes($minutes);
            $selects .= ", sum(case when created_at < ? then 1 else 0 end) as over_{$minutes}m";
            $bindings[] = $cutoff;
            $overThresholds[$minutes] = 0;
        }

        $row = NotificationLogDelivery::query()
            ->where('status', 'pending')
            ->where(fn ($q) => $q->whereNull('next_retry_at')->orWhere('next_retry_at', '<=', $now))
            ->selectRaw($selects, $bindings)
            ->first();

        foreach ($thresholdMinutes as $minutes) {
            $minutes = max((int) $minutes, 1);
            $key = "over_{$minutes}m";
            $overThresholds[$minutes] = (int) ($row?->{$key} ?? 0);
        }

        return [
            'max_age_seconds' => $row?->max_age_seconds !== null ? (int) round((float) $row->max_age_seconds) : null,
            'avg_age_seconds' => $row?->avg_age_seconds !== null ? (int) round((float) $row->avg_age_seconds) : null,
            'over_thresholds' => $overThresholds,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function skippedByControlledReason(): array
    {
        $controlled = ['no-linked-account', 'channel-disabled', 'system-disabled'];

        $rows = NotificationLogDelivery::query()
            ->where('status', 'skipped')
            ->whereIn('last_error', $controlled)
            ->selectRaw('last_error, count(*) as total')
            ->groupBy('last_error')
            ->pluck('total', 'last_error');

        $result = [];
        foreach ($controlled as $reason) {
            $result[$reason] = (int) ($rows[$reason] ?? 0);
        }

        return $result;
    }
}
