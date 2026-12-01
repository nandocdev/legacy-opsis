<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\InventoryModule\Models\AssetDisposal;

class AssetDisposalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory.disposal.viewAny');
    }

    public function view(User $user, ?AssetDisposal $disposal = null): bool
    {
        return $user->can('inventory.disposal.view');
    }

    public function create(User $user): bool
    {
        return $user->can('inventory.disposal.create');
    }

    public function update(User $user, ?AssetDisposal $disposal = null): bool
    {
        return $user->can('inventory.disposal.update');
    }

    public function submit(User $user): bool
    {
        return $user->can('inventory.disposal.submit');
    }

    public function review(User $user): bool
    {
        return $user->can('inventory.disposal.review');
    }

    public function assess(User $user): bool
    {
        return $user->can('inventory.disposal.assess');
    }

    public function approve(User $user): bool
    {
        return $user->can('inventory.disposal.approve');
    }

    public function reject(User $user): bool
    {
        return $user->can('inventory.disposal.reject');
    }

    public function execute(User $user): bool
    {
        return $user->can('inventory.disposal.execute');
    }

    public function cancel(User $user): bool
    {
        return $user->can('inventory.disposal.cancel');
    }
}
