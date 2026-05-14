<?php

namespace App\Modules\School\IdCardManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum IdCardPermissions: string implements ModelPermission
{
    case VIEW_ID_CARDS = 'id-cards.view';
    case ISSUE_ID_CARDS = 'id-cards.issue';
    case REVOKE_ID_CARDS = 'id-cards.revoke';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_ID_CARDS => 'View issued ID cards',
            self::ISSUE_ID_CARDS => 'Issue ID cards to staff and students',
            self::REVOKE_ID_CARDS => 'Revoke or deactivate issued ID cards',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_ID_CARDS,
            self::ISSUE_ID_CARDS,
            self::REVOKE_ID_CARDS => ModuleEnum::ID_CARD_MANAGEMENT,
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
