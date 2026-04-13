<?php

namespace App\Modules\School\SystemSettings\Policies;

use App\Models\User;
use App\Modules\School\SystemSettings\Models\CityWeather;
use App\Modules\School\SystemSettings\Permissions\CityWeatherPermissions;

class CityWeatherPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(CityWeatherPermissions::VIEW_CITY_WEATHER->value);
    }

    public function view(User $user, CityWeather $cityWeather): bool
    {
        return $user->hasPermissionTo(CityWeatherPermissions::VIEW_CITY_WEATHER->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(CityWeatherPermissions::CREATE_CITY_WEATHER->value);
    }

    public function update(User $user, CityWeather $cityWeather): bool
    {
        return $user->hasPermissionTo(CityWeatherPermissions::EDIT_CITY_WEATHER->value);
    }

    public function delete(User $user, CityWeather $cityWeather): bool
    {
        return $user->hasPermissionTo(CityWeatherPermissions::DELETE_CITY_WEATHER->value);
    }

    public function restore(User $user, CityWeather $cityWeather): bool
    {
        return $user->hasPermissionTo(CityWeatherPermissions::DELETE_CITY_WEATHER->value);
    }

    public function forceDelete(User $user, CityWeather $cityWeather): bool
    {
        return $user->hasPermissionTo(CityWeatherPermissions::DELETE_CITY_WEATHER->value);
    }
}
