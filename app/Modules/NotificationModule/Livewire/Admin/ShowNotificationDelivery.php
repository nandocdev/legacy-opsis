<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Livewire\Admin;

use App\Modules\NotificationModule\Queries\GetNotificationLogDeliverySummaryQuery;
use App\Modules\NotificationModule\Queries\GetNotificationLogDetailQuery;
use App\Modules\NotificationModule\Queries\ListNotificationLogDeliveriesQuery;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class ShowNotificationDelivery extends Component
{
    use WithPagination;

    public int $notificationLogId;

    public function mount(int $notificationLog): void
    {
        Gate::authorize('admin.system');
        $this->notificationLogId = $notificationLog;
    }

    public function render(
        GetNotificationLogDetailQuery $detail,
        GetNotificationLogDeliverySummaryQuery $summary,
        ListNotificationLogDeliveriesQuery $deliveries,
    ) {
        Gate::authorize('admin.system');

        $log = $detail->execute($this->notificationLogId);

        return view('notifications::livewire.admin.show-notification-delivery', [
            'log' => $log,
            'summary' => $summary->execute($log->id),
            'deliveries' => $deliveries->execute($log->id),
        ])->layout('layouts.app', ['title' => 'Detalle de notificación #'.$log->id]);
    }
}
