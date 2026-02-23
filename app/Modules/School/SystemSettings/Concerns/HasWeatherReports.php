<?php

namespace App\Modules\School\SystemSettings\Concerns;

use App\Modules\School\SystemSettings\Models\CityWeather;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasWeatherReports
{
    /**
     * Get all school weather reports
     */
    public function weatherReports(): MorphToMany
    {
        return $this->morphToMany(CityWeather::class, 'weatherable')
            ->withPivot('is_active')
            ->withTimestamps();
    }
}

