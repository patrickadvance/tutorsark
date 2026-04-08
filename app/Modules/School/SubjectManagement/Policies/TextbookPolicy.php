<?php

namespace App\Modules\School\SubjectManagement\Policies;

use App\Models\User;
use App\Modules\School\SubjectManagement\Models\Textbook;

class TextbookPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('textbooks.view');
    }

    public function view(User $user, Textbook $textbook): bool
    {
        return $user->hasPermissionTo('textbooks.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('textbooks.create');
    }

    public function update(User $user, Textbook $textbook): bool
    {
        return $user->hasPermissionTo('textbooks.edit');
    }

    public function delete(User $user, Textbook $textbook): bool
    {
        return $user->hasPermissionTo('textbooks.delete');
    }

    public function restore(User $user, Textbook $textbook): bool
    {
        return $user->hasPermissionTo('textbooks.create');
    }

    public function forceDelete(User $user, Textbook $textbook): bool
    {
        return $user->hasPermissionTo('textbooks.delete');
    }
}
