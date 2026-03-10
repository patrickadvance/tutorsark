<?php

namespace App\Modules\Universal\FormManagement\Policies;

use App\Models\User;
use App\Modules\Universal\FormManagement\Models\FormResponse;

class FormResponsePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('form_submissions.view');
    }

    public function view(User $user, FormResponse $formResponse): bool
    {
        if ($formResponse->submission?->submitted_by === $user->id) {
            return true;
        }

        return $user->hasPermissionTo('form_submissions.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('form_submissions.create');
    }

    public function update(User $user, FormResponse $formResponse): bool
    {
        return $user->hasPermissionTo('form_submissions.edit');
    }

    public function delete(User $user, FormResponse $formResponse): bool
    {
        return $user->hasPermissionTo('form_submissions.delete');
    }

    public function restore(User $user, FormResponse $formResponse): bool
    {
        return $user->hasPermissionTo('form_submissions.create');
    }

    public function forceDelete(User $user, FormResponse $formResponse): bool
    {
        return false;
    }
}
