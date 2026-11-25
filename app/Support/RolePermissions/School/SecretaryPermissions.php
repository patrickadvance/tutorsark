<?php

namespace App\Support\RolePermissions\School;

use App\Contracts\RolePermissionSet;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;
use App\Modules\School\UserManagement\Permissions\UserInvitationPermissions;
use App\Modules\School\UserManagement\Permissions\UserPermissions;

class SecretaryPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            StudentProfilePermissions::VIEW_STUDENT_PROFILES,
            UserPermissions::VIEW_USERS,
            UserInvitationPermissions::VIEW_INVITATIONS,
            UserInvitationPermissions::SEND_INVITATIONS,
            UserInvitationPermissions::CANCEL_INVITATIONS,
            UserInvitationPermissions::RESEND_INVITATIONS,
            CalendarEventPermissions::VIEW_CALENDAR_EVENTS,
            CalendarEventPermissions::CREATE_CALENDAR_EVENTS,
            CalendarEventPermissions::EDIT_CALENDAR_EVENTS,
            AnnouncementPermissions::VIEW_ANNOUNCEMENTS,
            AnnouncementPermissions::CREATE_ANNOUNCEMENTS,
            AnnouncementPermissions::EDIT_ANNOUNCEMENTS,
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
        ];
    }
}
