<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_DOCUMENTS->value);
    }

    public function view(User $user, Document $document): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_DOCUMENTS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::UPLOAD_DOCUMENTS->value);
    }

    public function update(User $user, Document $document): bool
    {
        return $user->hasPermissionTo(PermissionEnum::UPLOAD_DOCUMENTS->value);
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->hasPermissionTo(PermissionEnum::DELETE_DOCUMENTS->value);
    }

    public function download(User $user, Document $document): bool
    {
        return $user->hasPermissionTo(PermissionEnum::VIEW_DOCUMENTS->value);
    }
}
