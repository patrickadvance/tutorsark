<?php

namespace App\Modules\School\DocumentManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum DocumentRequirementPermissions: string implements ModelPermission
{
    case MANAGE_DOCUMENT_REQUIREMENTS = 'documents.manage-requirements';

    public function description(): string
    {
        return match ($this) {
            self::MANAGE_DOCUMENT_REQUIREMENTS => 'Create, edit, and delete document requirements',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::MANAGE_DOCUMENT_REQUIREMENTS => ModuleEnum::DOCUMENT_MANAGEMENT,
        };
    }

    public function isDefault(): bool
    {
        return match ($this) {
            default => false,
        };
    }

    public function isPlatform(): bool
    {
        return match ($this) {
            default => false,
        };
    }
}
