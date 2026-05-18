<?php

namespace App\Modules\School\AnnouncementManagement\Policies;

use App\Models\User;
use App\Modules\School\AnnouncementManagement\Models\Announcement;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;

class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(AnnouncementPermissions::VIEW_ANNOUNCEMENTS->value);
    }

    public function view(User $user, Announcement $announcement): bool
    {
        return $user->hasPermissionTo(AnnouncementPermissions::VIEW_ANNOUNCEMENTS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(AnnouncementPermissions::CREATE_ANNOUNCEMENTS->value);
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $user->hasPermissionTo(AnnouncementPermissions::EDIT_ANNOUNCEMENTS->value);
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $user->hasPermissionTo(AnnouncementPermissions::DELETE_ANNOUNCEMENTS->value);
    }
}
