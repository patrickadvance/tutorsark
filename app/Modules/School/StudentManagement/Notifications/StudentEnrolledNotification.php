<?php

namespace App\Modules\School\StudentManagement\Notifications;

use App\Enums\NotificationType;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use App\Notifications\SchoolUserNotification;

class StudentEnrolledNotification extends SchoolUserNotification
{
    public function __construct(
        public StudentProfile $studentProfile,
    ) {
        $schoolName = tenant()?->name ?? 'the school';

        $message = "You have been enrolled as a student of {$schoolName}.";

        if ($studentProfile->student_no) {
            $message .= " Your student number is {$studentProfile->student_no}.";
        }

if ($studentProfile->admission_date) {
            $enrolledDate = $studentProfile->admission_date->format('M d, Y');
            $message .= " Admission date: {$enrolledDate}.";
        }

        parent::__construct(
            title: 'Welcome, Student!',
            message: $message,
            type: NotificationType::SUCCESS,
            tags: ['student', 'onboarding'],
        );
    }
}
