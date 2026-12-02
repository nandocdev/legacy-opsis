<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Livewire\Admin;

use App\Modules\NotificationModule\DTOs\NotificationDeliveryHistoryFiltersDTO;
use App\Modules\NotificationModule\Queries\ListNotificationDeliveryHistoryQuery;
use App\Shared\Enums\NotificationType;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class ManageNotificationDeliveries extends Component
{
    use WithPagination;

    public string $from = '';

    public string $to = '';

    public string $type = '';

    public string $recipient = '';

    public string $channel = '';

    public string $deliveryStatus = '';

    public string $severity = '';

    public function mount(): void
    {
        Gate::authorize('admin.system');
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['from', 'to', 'type', 'recipient', 'channel', 'deliveryStatus', 'severity'], true)) {
            $this->resetPage();
        }
    }

    public function render(ListNotificationDeliveryHistoryQuery $query)
    {
        Gate::authorize('admin.system');

        $filters = new NotificationDeliveryHistoryFiltersDTO(
            from: $this->from !== '' ? $this->from.' 00:00:00' : null,
            to: $this->to !== '' ? $this->to.' 23:59:59' : null,
            type: $this->type !== '' ? $this->type : null,
            recipient: $this->recipient !== '' ? $this->recipient : null,
            channel: $this->channel !== '' ? $this->channel : null,
            deliveryStatus: $this->deliveryStatus !== '' ? $this->deliveryStatus : null,
            severity: $this->severity !== '' ? $this->severity : null,
        );

        $logs = $query->execute($filters);
        $indicators = $query->indicators($filters);

        return view('notifications::livewire.admin.manage-notification-deliveries', [
            'logs' => $logs,
            'indicators' => $indicators,
            'typeOptions' => NotificationType::cases(),
            'statusOptions' => [
                '' => 'Todos los estados',
                'pending' => 'Pendiente',
                'delivered' => 'Entregada',
                'failed' => 'Fallida',
                'skipped' => 'Omitida',
                'cancelled' => 'Cancelada',
            ],
            'severityOptions' => [
                '' => 'Todas las severidades',
                'info' => 'Info',
                'warning' => 'Warning',
                'critical' => 'Critical',
            ],
            'channelOptions' => [
                '' => 'Todos los canales',
                'webex' => 'Webex',
            ],
        ])->layout('layouts.app', ['title' => 'Historial de entregas']);
    }
}
