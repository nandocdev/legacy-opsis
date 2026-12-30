<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Services;

use App\Modules\CoreModule\Models\User;
use App\Shared\Contracts\Identity\UserInterface;
use App\Shared\Contracts\Identity\UserLookupInterface;

class UserLookupService implements UserLookupInterface
{
    public function exists(int|string $userId): bool
    {
        return User::query()->whereKey($userId)->exists();
    }

    public function find(int|string $userId): ?UserInterface
    {
        return User::query()->find($userId);
    }
}
