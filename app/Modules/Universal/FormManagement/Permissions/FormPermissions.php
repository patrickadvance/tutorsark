<?php

namespace App\Modules\Universal\FormManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum FormPermissions: string implements ModelPermission
{
    case VIEW_FORMS = 'forms.view';
    case CREATE_FORMS = 'forms.create';
    case EDIT_FORMS = 'forms.edit';
    case DELETE_FORMS = 'forms.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_FORMS => 'View forms and input types',
            self::CREATE_FORMS => 'Create new forms and input types',
            self::EDIT_FORMS => 'Edit existing forms, fields, and input types',
            self::DELETE_FORMS => 'Delete forms and input types',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_FORMS,
            self::CREATE_FORMS,
            self::EDIT_FORMS,
            self::DELETE_FORMS => ModuleEnum::FORM_MANAGEMENT,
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
