<?php

namespace App\Modules\Universal\FormManagement\Enums;

enum SubmissionStatus: string
{
    case SUBMITTED = 'submitted';
    case IN_REVIEW = 'in_review';
    case REVIEWED = 'reviewed';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::SUBMITTED => 'Submitted',
            self::IN_REVIEW => 'In Review',
            self::REVIEWED => 'Reviewed',
            self::ACCEPTED => 'Accepted',
            self::REJECTED => 'Rejected',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SUBMITTED => 'secondary',
            self::IN_REVIEW => 'outline',
            self::REVIEWED => 'default',
            self::ACCEPTED => 'default',
            self::REJECTED => 'destructive',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::SUBMITTED, self::IN_REVIEW]);
    }
}
