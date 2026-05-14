<?php

namespace App\Modules\Universal\FormManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum FormFieldPermissions: string implements ModelPermission
{
    case VIEW_FORM_FIELDS = 'form-fields.view';
    case EDIT_FORM_FIELDS = 'form-fields.edit';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_FORM_FIELDS => 'View form fields',
            self::EDIT_FORM_FIELDS => 'Create, edit, and delete form fields',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_FORM_FIELDS,
            self::EDIT_FORM_FIELDS => ModuleEnum::FORM_MANAGEMENT,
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
