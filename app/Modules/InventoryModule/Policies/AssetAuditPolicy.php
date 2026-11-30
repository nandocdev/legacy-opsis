<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\InventoryModule\Models\AssetAudit;

class AssetAuditPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory.audit.viewAny');
    }

    public function view(User $user, ?AssetAudit $audit = null): bool
    {
        return $user->can('inventory.audit.view');
    }

    public function create(User $user): bool
    {
        return $user->can('inventory.audit.create');
    }

    public function update(User $user, ?AssetAudit $audit = null): bool
    {
        return $user->can('inventory.audit.update');
    }

    public function plan(User $user): bool
    {
        return $user->can('inventory.audit.plan');
    }

    public function start(User $user): bool
    {
        return $user->can('inventory.audit.start');
    }

    public function verify(User $user): bool
    {
        return $user->can('inventory.audit.verify');
    }

    public function registerFinding(User $user): bool
    {
        return $user->can('inventory.audit.finding');
    }

    public function complete(User $user): bool
    {
        return $user->can('inventory.audit.complete');
    }

    public function review(User $user): bool
    {
        return $user->can('inventory.audit.review');
    }

    public function approve(User $user): bool
    {
        return $user->can('inventory.audit.approve');
    }

    public function reject(User $user): bool
    {
        return $user->can('inventory.audit.reject');
    }

    public function close(User $user): bool
    {
        return $user->can('inventory.audit.close');
    }

    public function cancel(User $user): bool
    {
        return $user->can('inventory.audit.cancel');
    }

    public function resolve(User $user): bool
    {
        return $user->can('inventory.audit.resolve');
    }
}
