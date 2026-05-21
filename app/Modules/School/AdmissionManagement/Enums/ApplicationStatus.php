<?php

namespace App\Modules\School\AdmissionManagement\Enums;

enum ApplicationStatus: string
{
    case AWAITING_PAYMENT = 'awaiting_payment';
    case PENDING = 'pending';
    case IN_REVIEW = 'in_review';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case WAITLISTED = 'waitlisted';
    case WITHDRAWN = 'withdrawn';
    case ENROLLED = 'enrolled';

    public function label(): string
    {
        return match ($this) {
            self::AWAITING_PAYMENT => 'Awaiting Payment',
            self::PENDING    => 'Pending',
            self::IN_REVIEW  => 'In Review',
            self::APPROVED   => 'Approved',
            self::REJECTED   => 'Rejected',
            self::WAITLISTED => 'Waitlisted',
            self::WITHDRAWN  => 'Withdrawn',
            self::ENROLLED   => 'Enrolled',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::AWAITING_PAYMENT => 'warning',
            self::PENDING    => 'secondary',
            self::IN_REVIEW  => 'warning',
            self::APPROVED   => 'info',
            self::REJECTED   => 'destructive',
            self::WAITLISTED => 'outline',
            self::WITHDRAWN  => 'outline',
            self::ENROLLED   => 'success',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::AWAITING_PAYMENT, self::PENDING, self::IN_REVIEW, self::APPROVED, self::WAITLISTED]);
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn ($s) => [
            'value'       => $s->value,
            'label'       => $s->label(),
            'variant'     => $s->badgeVariant(),
            'destructive' => ! $s->isActive(),
        ])->all();
    }
}
