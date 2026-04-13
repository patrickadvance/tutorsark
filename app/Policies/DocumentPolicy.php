<?php

namespace App\Policies;

use App\Modules\School\DocumentManagement\Permissions\DocumentPermissions;
use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(DocumentPermissions::VIEW_DOCUMENTS->value);
    }

    public function view(User $user, Document $document): bool
    {
        return $user->hasPermissionTo(DocumentPermissions::VIEW_DOCUMENTS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(DocumentPermissions::UPLOAD_DOCUMENTS->value);
    }

    public function update(User $user, Document $document): bool
    {
        return $user->hasPermissionTo(DocumentPermissions::UPLOAD_DOCUMENTS->value);
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->hasPermissionTo(DocumentPermissions::DELETE_DOCUMENTS->value);
    }

    public function download(User $user, Document $document): bool
    {
        return $user->hasPermissionTo(DocumentPermissions::VIEW_DOCUMENTS->value);
    }
}
