<?php

namespace App\Modules\Universal\FormManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum FormResponsePermissions: string implements ModelPermission
{
    case VIEW_FORM_RESPONSES = 'form-responses.view';
    case CREATE_FORM_RESPONSES = 'form-responses.create';
    case EDIT_FORM_RESPONSES = 'form-responses.edit';
    case DELETE_FORM_RESPONSES = 'form-responses.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_FORM_RESPONSES => 'View form responses',
            self::CREATE_FORM_RESPONSES => 'Submit form responses',
            self::EDIT_FORM_RESPONSES => 'Edit form responses',
            self::DELETE_FORM_RESPONSES => 'Delete form responses',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_FORM_RESPONSES,
            self::CREATE_FORM_RESPONSES,
            self::EDIT_FORM_RESPONSES,
            self::DELETE_FORM_RESPONSES => ModuleEnum::FORM_MANAGEMENT,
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
