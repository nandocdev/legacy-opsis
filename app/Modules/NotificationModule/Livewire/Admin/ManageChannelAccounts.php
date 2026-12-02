<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Livewire\Admin;

use App\Modules\NotificationModule\Actions\AdminUnlinkChannelAccountAction;
use App\Modules\NotificationModule\Queries\ListNotificationChannelAccountsQuery;
use App\Modules\NotificationModule\Queries\ListUsersWithoutChannelAccountQuery;
use Flux;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class ManageChannelAccounts extends Component
{
    use WithPagination;

    public string $search = '';

    public string $channel = '';

    public string $status = '';

    public function mount(): void
    {
        Gate::authorize('admin.system');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingChannel(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function unlink(int $accountId, AdminUnlinkChannelAccountAction $action): void
    {
        Gate::authorize('admin.system');

        try {
            $action->execute($accountId);
            Flux::toast('Vinculación desvinculada correctamente.', variant: 'success');
        } catch (\Throwable $e) {
            report($e);
            Flux::toast($e->getMessage() ?: 'No se pudo desvincular la cuenta.', variant: 'danger');
        }
    }

    public function render(ListNotificationChannelAccountsQuery $query, ListUsersWithoutChannelAccountQuery $usersWithoutLink)
    {
        Gate::authorize('admin.system');

        $channel = $this->channel !== '' ? $this->channel : null;
        $isNoLinked = $this->status === 'no_linked';
        $accounts = $isNoLinked
            ? null
            : $query->execute([
                'search' => $this->search,
                'channel' => $channel,
                'status' => $this->status !== '' ? $this->status : null,
            ]);
        $usersWithoutAccount = $isNoLinked
            ? $usersWithoutLink->execute($channel ?? 'webex', $this->search)
            : null;

        return view('notifications::livewire.admin.manage-channel-accounts', [
            'accounts' => $accounts,
            'usersWithoutAccount' => $usersWithoutAccount,
            'isNoLinked' => $isNoLinked,
            'channelOptions' => [
                '' => 'Todos los canales',
                'webex' => 'Webex',
            ],
            'statusOptions' => [
                '' => 'Todos los estados',
                'verified' => 'Verificada',
                'pending' => 'Pendiente de verificación',
                'inactive' => 'Inactiva / desvinculada',
                'no_linked' => 'Sin vinculación activa',
            ],
        ])->layout('layouts.app', ['title' => 'Vinculaciones de canales']);
    }
}
