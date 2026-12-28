<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Livewire;

use App\Modules\NotificationModule\Actions\GenerateWebexLinkChallengeAction;
use App\Modules\NotificationModule\Actions\UnlinkWebexAccountAction;
use App\Modules\NotificationModule\Queries\GetNotificationChannelAccountsQuery;
use Flux;
use Livewire\Component;

// NTF-019: Autogestión de vinculación Webex. Solo opera sobre el usuario autenticado;
// la lógica vive en Actions, aquí solo estado de presentación (sin Eloquent directo).
class ManageWebexLink extends Component
{
    public ?string $code = null;

    public ?string $expiresAt = null;

    public ?array $account = null;

    public function mount(GetNotificationChannelAccountsQuery $accounts): void
    {
        $this->refreshAccount($accounts);
    }

    public function generate(GenerateWebexLinkChallengeAction $action): void
    {
        abort_if(auth()->id() === null, 403);

        $result = $action->execute((int) auth()->id());

        $this->code = $result->code;
        $this->expiresAt = $result->expiresAt;

        Flux::toast('Código generado. Envíalo al bot por mensaje directo.', variant: 'success');
    }

    public function unlink(UnlinkWebexAccountAction $action, GetNotificationChannelAccountsQuery $accounts): void
    {
        abort_if(auth()->id() === null, 403);

        $action->execute((int) auth()->id());

        $this->reset('code', 'expiresAt');
        $this->refreshAccount($accounts);

        Flux::toast('Cuenta desvinculada.', variant: 'success');
    }

    public function refreshStatus(GetNotificationChannelAccountsQuery $accounts): void
    {
        $this->refreshAccount($accounts);
    }

    public function render()
    {
        return view('notifications::livewire.manage-webex-link')
            ->layout('layouts.app', ['title' => 'Vincular Webex']);
    }

    private function refreshAccount(GetNotificationChannelAccountsQuery $accounts): void
    {
        $account = $accounts->execute((int) auth()->id(), 'webex', true)->first();

        $this->account = $account === null ? null : [
            'external_email' => $account->external_email,
            'linked_at' => $account->linked_at?->toIso8601String(),
            'is_verified' => $account->is_verified,
        ];
    }
}
