<?php

namespace App\Modules\Universal\FormManagement\Permissions;

use App\Enums\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum FormFieldPermissions: string implements ModulePermission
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

    public function module(): ModuleEnum
    {
        return ModuleEnum::FORM_MANAGEMENT;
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
