<?php

namespace App\Enums;

enum NotificationTag: string
{
    case ASSIGNMENT = 'Assignment';
    case GRADE = 'Grade';
    case MEETING = 'Meeting';
    case DOCUMENT = 'Document';
    case PAYMENT = 'Payment';
    case CLASS_SCHEDULE = 'Class';
    case EXAM = 'Exam';
    case MESSAGE = 'Message';
    case PROFILE = 'Profile';
    case ATTENDANCE = 'Attendance';
    case COURSE = 'Course';
    case CERTIFICATE = 'Certificate';
    case FEE = 'Fee';
    case ANNOUNCEMENT = 'Announcement';
    case EVENT = 'Event';
    case URGENT = 'Urgent';
    case IMPORTANT = 'Important';
    case LIBRARY = 'Library';
    case SURVEY = 'Survey';
    case SYSTEM = 'System';

    public function icon(): string
    {
        return match($this) {
            self::ASSIGNMENT => 'file-text',
            self::GRADE => 'award',
            self::MEETING => 'calendar',
            self::DOCUMENT => 'file',
            self::PAYMENT => 'credit-card',
            self::CLASS_SCHEDULE => 'book-open',
            self::EXAM => 'clipboard-check',
            self::MESSAGE => 'message-square',
            self::PROFILE => 'user',
            self::ATTENDANCE => 'check-square',
            self::COURSE => 'graduation-cap',
            self::CERTIFICATE => 'award',
            self::FEE => 'dollar-sign',
            self::ANNOUNCEMENT => 'megaphone',
            self::EVENT => 'calendar-days',
            self::URGENT => 'alert-circle',
            self::IMPORTANT => 'star',
            self::LIBRARY => 'library',
            self::SURVEY => 'clipboard-list',
            self::SYSTEM => 'settings',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::URGENT => 'destructive',
            self::IMPORTANT => 'default',
            default => 'secondary',
        };
    }
}
