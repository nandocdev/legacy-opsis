<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Livewire\Users;

use App\Modules\CoreModule\Actions\UpdateUserAction;
use App\Modules\CoreModule\Livewire\Forms\UserForm;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Policies\UserPolicy;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Editar Usuario')]
class EditUser extends Component
{
    public User $user;

    public UserForm $form;

    public function mount(User $user): void
    {
        $this->authorize('update', $user);

        $this->user = $user;
        $this->form->set($user);
    }

    /**
     * Actualiza el usuario existente delegando en la Action.
     */
    public function save(UpdateUserAction $action)
    {
        $this->authorize('update', $this->user);

        $actor = auth()->user();
        abort_if(! $actor instanceof User, 403);

        $this->validate();

        $action->execute($actor, $this->user, $this->form->toDTO());

        toast('El perfil del usuario ha sido actualizado.');

        return $this->redirectRoute('users.index', navigate: true);
    }

    public function render()
    {
        $actor = auth()->user();

        return view('core::livewire.users.edit-user', [
            'available_roles' => $actor instanceof User
                ? app(UserPolicy::class)->assignableRoles($actor)
                : collect(),
        ]);
    }
}
