<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Models\Form;

class FormPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('quality.forms.view');
    }

    public function view(User $user, Form $form): bool
    {
        return $user->hasPermissionTo('quality.forms.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('quality.forms.manage');
    }

    public function update(User $user, Form $form): bool
    {
        return $user->hasPermissionTo('quality.forms.manage');
    }

    public function publish(User $user, Form $form): bool
    {
        return $user->hasPermissionTo('quality.forms.manage');
    }
}
