<?php

namespace App\Modules\School\TransportManagement\Enums;

enum ScheduleType: string
{
    case PICKUP = 'pickup';
    case DROPOFF = 'dropoff';
    case ROUND_TRIP = 'round_trip';

    public function label(): string
    {
        return match ($this) {
            self::PICKUP => 'Pickup',
            self::DROPOFF => 'Dropoff',
            self::ROUND_TRIP => 'Round Trip',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PICKUP => 'info',
            self::DROPOFF => 'warning',
            self::ROUND_TRIP => 'success',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn (self $type) => [
            'value' => $type->value,
            'label' => $type->label(),
            'variant' => $type->badgeVariant(),
        ])->all();
    }

    /**
     * Returns the schedule types that conflict with this type.
     * round_trip conflicts with pickup and dropoff, and vice versa.
     */
    public function conflictsWith(): array
    {
        return match ($this) {
            self::PICKUP => [self::ROUND_TRIP->value],
            self::DROPOFF => [self::ROUND_TRIP->value],
            self::ROUND_TRIP => [self::PICKUP->value, self::DROPOFF->value],
        };
    }
}
