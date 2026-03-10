<?php

namespace App\Modules\Universal\FormManagement\Policies;

use App\Models\User;
use App\Modules\Universal\FormManagement\Models\FormField;

class FormFieldPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('forms.view');
    }

    public function view(User $user, FormField $formField): bool
    {
        return $user->hasPermissionTo('forms.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('forms.edit');
    }

    public function update(User $user, FormField $formField): bool
    {
        return $user->hasPermissionTo('forms.edit');
    }

    public function delete(User $user, FormField $formField): bool
    {
        return $user->hasPermissionTo('forms.edit');
    }

    public function restore(User $user, FormField $formField): bool
    {
        return $user->hasPermissionTo('forms.edit');
    }

    public function forceDelete(User $user, FormField $formField): bool
    {
        return false;
    }
}
