<?php

namespace App\Modules\School\UserManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum UserInvitationPermissions: string implements ModelPermission
{
    case VIEW_INVITATIONS = 'invitations.view';
    case SEND_INVITATIONS = 'invitations.send';
    case CANCEL_INVITATIONS = 'invitations.cancel';
    case RESEND_INVITATIONS = 'invitations.resend';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_INVITATIONS => 'View all sent invitations',
            self::SEND_INVITATIONS => 'Send new invitations to join the school',
            self::CANCEL_INVITATIONS => 'Cancel pending invitations',
            self::RESEND_INVITATIONS => 'Resend pending invitations',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_INVITATIONS,
            self::SEND_INVITATIONS,
            self::CANCEL_INVITATIONS,
            self::RESEND_INVITATIONS => ModuleEnum::USER_MANAGEMENT,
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
