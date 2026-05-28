<?php

namespace App\Modules\School\LibraryManagement\Enums;

enum ReservationStatus: string
{
    case PENDING          = 'pending';
    case READY_FOR_PICKUP = 'ready_for_pickup';
    case FULFILLED        = 'fulfilled';
    case CANCELLED        = 'cancelled';
    case EXPIRED          = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PENDING          => 'Pending',
            self::READY_FOR_PICKUP => 'Ready for Pickup',
            self::FULFILLED        => 'Fulfilled',
            self::CANCELLED        => 'Cancelled',
            self::EXPIRED          => 'Expired',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PENDING          => 'outline',
            self::READY_FOR_PICKUP => 'warning',
            self::FULFILLED        => 'success',
            self::CANCELLED        => 'secondary',
            self::EXPIRED          => 'secondary',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn (self $case) => [
            'value'   => $case->value,
            'label'   => $case->label(),
            'variant' => $case->badgeVariant(),
        ])->all();
    }
}
