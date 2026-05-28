<?php

namespace App\Modules\School\TransportManagement\Enums;

enum MaintenanceType: string
{
    case SERVICING               = 'servicing';
    case OIL_CHANGE              = 'oil_change';
    case FILTER_CHANGE           = 'filter_change';
    case TIRE_ROTATION           = 'tire_rotation';
    case TIRE_REPLACEMENT        = 'tire_replacement';
    case BRAKE_SERVICE           = 'brake_service';
    case BATTERY_SERVICE         = 'battery_service';
    case ALIGNMENT               = 'alignment';
    case ENGINE_REPAIR           = 'engine_repair';
    case TRANSMISSION_REPAIR     = 'transmission_repair';
    case ELECTRICAL_REPAIR       = 'electrical_repair';
    case SUSPENSION_REPAIR       = 'suspension_repair';
    case BODY_REPAIR             = 'body_repair';
    case INSPECTION              = 'inspection';
    case ROADWORTHINESS          = 'roadworthiness';
    case INSURANCE               = 'insurance';
    case REGISTRATION            = 'registration';
    case CLEANING                = 'cleaning';
    case AIR_CONDITIONING_SERVICE = 'air_conditioning_service';
    case BREAKDOWN_REPAIR        = 'breakdown_repair';
    case OTHER                   = 'other';

    public function label(): string
    {
        return match ($this) {
            self::SERVICING                => 'Servicing',
            self::OIL_CHANGE               => 'Oil Change',
            self::FILTER_CHANGE            => 'Filter Change',
            self::TIRE_ROTATION            => 'Tire Rotation',
            self::TIRE_REPLACEMENT         => 'Tire Replacement',
            self::BRAKE_SERVICE            => 'Brake Service',
            self::BATTERY_SERVICE          => 'Battery Service',
            self::ALIGNMENT                => 'Alignment',
            self::ENGINE_REPAIR            => 'Engine Repair',
            self::TRANSMISSION_REPAIR      => 'Transmission Repair',
            self::ELECTRICAL_REPAIR        => 'Electrical Repair',
            self::SUSPENSION_REPAIR        => 'Suspension Repair',
            self::BODY_REPAIR              => 'Body Repair',
            self::INSPECTION               => 'Inspection',
            self::ROADWORTHINESS           => 'Roadworthiness',
            self::INSURANCE                => 'Insurance',
            self::REGISTRATION             => 'Registration',
            self::CLEANING                 => 'Cleaning',
            self::AIR_CONDITIONING_SERVICE => 'Air Conditioning Service',
            self::BREAKDOWN_REPAIR         => 'Breakdown Repair',
            self::OTHER                    => 'Other',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::SERVICING, self::OIL_CHANGE, self::FILTER_CHANGE                => 'info',
            self::TIRE_ROTATION, self::TIRE_REPLACEMENT, self::ALIGNMENT          => 'secondary',
            self::BRAKE_SERVICE, self::BATTERY_SERVICE                            => 'warning',
            self::ENGINE_REPAIR, self::TRANSMISSION_REPAIR, self::BREAKDOWN_REPAIR => 'destructive',
            self::ELECTRICAL_REPAIR, self::SUSPENSION_REPAIR                      => 'warning',
            self::BODY_REPAIR, self::CLEANING                                     => 'secondary',
            self::INSPECTION, self::ROADWORTHINESS                                => 'success',
            self::INSURANCE, self::REGISTRATION                                   => 'outline',
            self::AIR_CONDITIONING_SERVICE                                        => 'info',
            self::OTHER                                                            => 'outline',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn (self $type) => [
            'value'   => $type->value,
            'label'   => $type->label(),
            'variant' => $type->badgeVariant(),
        ])->all();
    }
}
