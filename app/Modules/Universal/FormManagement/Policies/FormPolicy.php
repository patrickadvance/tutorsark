<?php

namespace App\Modules\Universal\FormManagement\Policies;

use App\Models\User;
use App\Modules\Universal\FormManagement\Models\Form;

class FormPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('forms.view');
    }

    public function view(User $user, Form $form): bool
    {
        return $user->hasPermissionTo('forms.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('forms.create');
    }

    public function update(User $user, Form $form): bool
    {
        return $user->hasPermissionTo('forms.edit');
    }

    public function delete(User $user, Form $form): bool
    {
        return $user->hasPermissionTo('forms.delete');
    }

    public function restore(User $user, Form $form): bool
    {
        return $user->hasPermissionTo('forms.create');
    }

    public function forceDelete(User $user, Form $form): bool
    {
        return false;
    }
}
