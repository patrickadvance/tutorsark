<?php

namespace App\Modules\Universal\FormManagement\Policies;

use App\Modules\Universal\FormManagement\Permissions\FormPermissions;
use App\Models\User;
use App\Modules\Universal\FormManagement\Models\Form;

class FormPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(FormPermissions::VIEW_FORMS->value);
    }

    public function view(User $user, Form $form): bool
    {
        return $user->hasPermissionTo(FormPermissions::VIEW_FORMS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(FormPermissions::CREATE_FORMS->value);
    }

    public function update(User $user, Form $form): bool
    {
        return $user->hasPermissionTo(FormPermissions::EDIT_FORMS->value);
    }

    public function delete(User $user, Form $form): bool
    {
        return $user->hasPermissionTo(FormPermissions::DELETE_FORMS->value);
    }

    public function restore(User $user, Form $form): bool
    {
        return $user->hasPermissionTo(FormPermissions::CREATE_FORMS->value);
    }

    public function forceDelete(User $user, Form $form): bool
    {
        return false;
    }
}
