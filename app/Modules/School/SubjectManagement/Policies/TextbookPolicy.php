<?php

namespace App\Modules\School\SubjectManagement\Policies;

use App\Modules\School\SubjectManagement\Permissions\TextbookPermissions;
use App\Models\User;
use App\Modules\School\SubjectManagement\Models\Textbook;

class TextbookPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(TextbookPermissions::VIEW_TEXTBOOKS->value);
    }

    public function view(User $user, Textbook $textbook): bool
    {
        return $user->hasPermissionTo(TextbookPermissions::VIEW_TEXTBOOKS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(TextbookPermissions::CREATE_TEXTBOOKS->value);
    }

    public function update(User $user, Textbook $textbook): bool
    {
        return $user->hasPermissionTo(TextbookPermissions::EDIT_TEXTBOOKS->value);
    }

    public function delete(User $user, Textbook $textbook): bool
    {
        return $user->hasPermissionTo(TextbookPermissions::DELETE_TEXTBOOKS->value);
    }

    public function restore(User $user, Textbook $textbook): bool
    {
        return $user->hasPermissionTo(TextbookPermissions::CREATE_TEXTBOOKS->value);
    }

    public function forceDelete(User $user, Textbook $textbook): bool
    {
        return $user->hasPermissionTo(TextbookPermissions::DELETE_TEXTBOOKS->value);
    }
}
