<?php

namespace App\Modules\School\AdmissionManagement\Enums;

enum ApplicationStatus: string
{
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
            self::PENDING    => 'secondary',
            self::IN_REVIEW  => 'outline',
            self::APPROVED   => 'default',
            self::REJECTED   => 'destructive',
            self::WAITLISTED => 'outline',
            self::WITHDRAWN  => 'outline',
            self::ENROLLED   => 'default',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::PENDING, self::IN_REVIEW, self::APPROVED, self::WAITLISTED]);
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
