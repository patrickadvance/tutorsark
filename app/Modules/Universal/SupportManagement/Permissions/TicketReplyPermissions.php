<?php

namespace App\Modules\Universal\SupportManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum TicketReplyPermissions: string implements ModelPermission
{
    case REPLY_TICKETS  = 'ticket-replies.reply';
    case DELETE_REPLIES = 'ticket-replies.delete';

    public function description(): string
    {
        return match ($this) {
            self::REPLY_TICKETS  => 'Reply to support tickets',
            self::DELETE_REPLIES => 'Delete ticket replies',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::REPLY_TICKETS => ModuleEnum::SUPPORT_MANAGEMENT,
            self::DELETE_REPLIES => null,
        };
    }

    public function isDefault(): bool
    {
        return false;
    }

    public function isPlatform(): bool
    {
        return match ($this) {
            // Only platform staff can delete replies
            self::DELETE_REPLIES => true,
            // Both platform staff and school users can reply
            default => false,
        };
    }
}
