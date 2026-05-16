<?php

namespace App\Permissions;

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
        return null;
    }

    public function isDefault(): bool
    {
        return false;
    }

    public function isPlatform(): bool
    {
        // All reply permissions belong to platform staff roles only.
        // School users (submitters) can reply by virtue of being the ticket owner — no permission required.
        return true;
    }
}
