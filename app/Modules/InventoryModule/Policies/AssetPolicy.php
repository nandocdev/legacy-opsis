<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\InventoryModule\Models\Asset;

class AssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory.viewAny');
    }

    public function view(User $user, ?Asset $asset = null): bool
    {
        return $user->can('inventory.view');
    }

    public function create(User $user): bool
    {
        return $user->can('inventory.create');
    }

    public function update(User $user, ?Asset $asset = null): bool
    {
        return $user->can('inventory.update');
    }

    public function delete(User $user, ?Asset $asset = null): bool
    {
        return $user->can('inventory.delete');
    }

    public function assign(User $user): bool
    {
        return $user->can('inventory.assign');
    }

    public function returnAsset(User $user): bool
    {
        return $user->can('inventory.return');
    }

    public function transfer(User $user): bool
    {
        return $user->can('inventory.transfer');
    }

    public function approveTransfer(User $user): bool
    {
        return $user->can('inventory.transferApprove');
    }

    public function rejectTransfer(User $user): bool
    {
        return $user->can('inventory.transferReject');
    }

    public function executeTransfer(User $user): bool
    {
        return $user->can('inventory.transferExecute');
    }

    public function cancelTransfer(User $user): bool
    {
        return $user->can('inventory.transferCancel');
    }
}
