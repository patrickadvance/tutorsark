<?php

namespace App\Modules\School\LibraryManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum LibraryMemberPermissions: string implements ModelPermission
{
    case VIEW_LIBRARY_MEMBERS   = 'library-members.view';
    case CREATE_LIBRARY_MEMBERS = 'library-members.create';
    case EDIT_LIBRARY_MEMBERS   = 'library-members.edit';
    case DELETE_LIBRARY_MEMBERS = 'library-members.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_LIBRARY_MEMBERS   => 'View library members',
            self::CREATE_LIBRARY_MEMBERS => 'Register new library members',
            self::EDIT_LIBRARY_MEMBERS   => 'Edit library members',
            self::DELETE_LIBRARY_MEMBERS => 'Delete library members',
        };
    }

    public function module(): ?ModuleEnum
    {
        return ModuleEnum::LIBRARY_MANAGEMENT;
    }

    public function isDefault(): bool
    {
        return false;
    }

    public function isPlatform(): bool
    {
        return false;
    }
}
