<?php

namespace App\Modules\Universal\FormManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum FormSubmissionPermissions: string implements ModelPermission
{
    case VIEW_FORM_SUBMISSIONS = 'form-submissions.view';
    case CREATE_FORM_SUBMISSIONS = 'form-submissions.create';
    case EDIT_FORM_SUBMISSIONS = 'form-submissions.edit';
    case DELETE_FORM_SUBMISSIONS = 'form-submissions.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_FORM_SUBMISSIONS => 'View form submissions',
            self::CREATE_FORM_SUBMISSIONS => 'Submit forms',
            self::EDIT_FORM_SUBMISSIONS => 'Review and update submission statuses',
            self::DELETE_FORM_SUBMISSIONS => 'Delete form submissions',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_FORM_SUBMISSIONS,
            self::CREATE_FORM_SUBMISSIONS,
            self::EDIT_FORM_SUBMISSIONS,
            self::DELETE_FORM_SUBMISSIONS => ModuleEnum::FORM_MANAGEMENT,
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
