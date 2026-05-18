<?php

namespace App\Modules\School\AnnouncementManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum AnnouncementPermissions: string implements ModelPermission
{
    case VIEW_ANNOUNCEMENTS   = 'announcements.view';
    case CREATE_ANNOUNCEMENTS = 'announcements.create';
    case EDIT_ANNOUNCEMENTS   = 'announcements.edit';
    case DELETE_ANNOUNCEMENTS = 'announcements.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_ANNOUNCEMENTS   => 'View school announcements',
            self::CREATE_ANNOUNCEMENTS => 'Create and send announcements to groups',
            self::EDIT_ANNOUNCEMENTS   => 'Edit existing announcements',
            self::DELETE_ANNOUNCEMENTS => 'Delete announcements',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_ANNOUNCEMENTS,
            self::CREATE_ANNOUNCEMENTS,
            self::EDIT_ANNOUNCEMENTS,
            self::DELETE_ANNOUNCEMENTS => ModuleEnum::ANNOUNCEMENT_MANAGEMENT,
        };
    }

    public function isDefault(): bool
    {
        return $this === self::VIEW_ANNOUNCEMENTS;
    }

    public function isPlatform(): bool
    {
        return false;
    }
}
