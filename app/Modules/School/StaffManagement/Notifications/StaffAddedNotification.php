<?php

namespace App\Modules\School\StaffManagement\Notifications;

use App\Enums\NotificationType;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Notifications\SchoolUserNotification;

class StaffAddedNotification extends SchoolUserNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public StaffProfile $staffProfile,
    ) {
        $schoolName = tenant()?->name ?? 'the school';
        $department = $staffProfile->user?->departments->first();

        $message = "You have been added as a staff member of {$schoolName}. Your staff number is {$staffProfile->staff_number}.";

        if ($department) {
            $message .= " Your primary department is {$department->name}.";
        }

        if ($staffProfile->probation_ends_at) {
            $probationDate = $staffProfile->probation_ends_at->format('M d, Y');
            $message .= " You are on probation until {$probationDate}.";
        }

        parent::__construct(
            title: 'Welcome to the Staff Team!',
            message: $message,
            type: NotificationType::SUCCESS,
            tags: ['staff', 'onboarding'],
        );
    }
}
