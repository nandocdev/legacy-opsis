<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Livewire\Admin;

use App\Shared\Enums\NotificationType;
use App\Shared\Services\NotificationConfigService;
use Flux;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class NotificationAdmin extends Component
{
    public array $configs = [];

    public ?string $editingEventType = null;

    public bool $editIsEnabled = true;

    public array $editChannels = [];

    public function mount(NotificationConfigService $service): void
    {
        Gate::authorize('admin.system');
        $this->loadConfigs($service);
    }

    public function loadConfigs(NotificationConfigService $service): void
    {
        $this->configs = array_map(function ($config) use ($service) {
            $type = NotificationType::tryFrom($config->event_type);
            $metadata = $type ? $service->metadata($type) : null;

            return [
                'id' => $config->id,
                'event_type' => $config->event_type,
                'label' => $metadata?->label ?? $config->label,
                'description' => $metadata?->description ?? $config->description,
                'category' => $metadata?->category ?? 'Otros',
                'suggested_severity' => $metadata?->suggestedSeverity ?? 'info',
                'mandatory' => $metadata?->mandatory ?? false,
                'is_enabled' => $config->is_enabled,
                'channels' => $config->channels ?? ['database', 'broadcast'],
            ];
        }, $service->getAllConfigs());
    }

    public function startEdit(string $eventType): void
    {
        Gate::authorize('admin.system');
        $config = collect($this->configs)->firstWhere('event_type', $eventType);

        if (! $config) {
            return;
        }

        $this->editingEventType = $eventType;
        $this->editIsEnabled = $config['is_enabled'];
        $this->editChannels = $config['channels'];
    }

    public function cancelEdit(): void
    {
        $this->editingEventType = null;
        $this->reset('editIsEnabled', 'editChannels');
    }

    public function save(NotificationConfigService $service): void
    {
        Gate::authorize('admin.system');
        if (! $this->editingEventType) {
            return;
        }

        $type = NotificationType::tryFrom($this->editingEventType);
        $isMandatory = $type ? $service->isMandatory($type) : false;

        $service->upsert($this->editingEventType, [
            'is_enabled' => $isMandatory ? true : $this->editIsEnabled,
            'channels' => $this->editChannels,
        ]);

        $this->loadConfigs($service);
        $this->cancelEdit();

        Flux::toast('Configuración de notificación actualizada.', variant: 'success');
    }

    public function render()
    {
        $channelOptions = [
            'database' => 'Base de Datos',
            'broadcast' => 'Tiempo Real (Push)',
            'webex' => 'Webex (legacy)',
            'mail' => 'Correo Electrónico',
        ];

        return view('core::livewire.admin.notification-admin', [
            'channelOptions' => $channelOptions,
        ])->layout('layouts.app', ['title' => 'Administración de Notificaciones']);
    }
}
