<?php

namespace App\Modules\School\SystemSettings\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum CityWeatherPermissions: string implements ModelPermission
{
    case VIEW_CITY_WEATHER   = 'city-weather.view';
    case CREATE_CITY_WEATHER = 'city-weather.create';
    case EDIT_CITY_WEATHER   = 'city-weather.edit';
    case DELETE_CITY_WEATHER = 'city-weather.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_CITY_WEATHER   => 'View city weather reports',
            self::CREATE_CITY_WEATHER => 'Add cities to track weather',
            self::EDIT_CITY_WEATHER   => 'Edit city weather settings',
            self::DELETE_CITY_WEATHER => 'Remove cities from weather tracking',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_CITY_WEATHER,
            self::CREATE_CITY_WEATHER,
            self::EDIT_CITY_WEATHER,
            self::DELETE_CITY_WEATHER => ModuleEnum::SCHOOL_SYSTEM_SETTINGS,
        };
    }

    public function isDefault(): bool
    {
        return match ($this) {
            default => false,
        };
    }

    public function isPlatform(): bool
    {
        return match ($this) {
            default => false,
        };
    }
}
