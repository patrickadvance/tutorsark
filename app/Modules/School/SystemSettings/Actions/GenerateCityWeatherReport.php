<?php

namespace App\Modules\School\SystemSettings\Actions;

use App\Modules\School\SystemSettings\Jobs\GetCityWeatherReport;
use App\Modules\School\SystemSettings\Models\CityWeather;

class GenerateCityWeatherReport
{
    /**
     * Dispatch a GetCityWeatherReport job for every known city.
     * Chunked to avoid loading all 100+ models into memory at once.
     */
    public function __invoke(): void
    {
        CityWeather::query()
            ->chunk(25, function ($cities) {
                foreach ($cities as $city) {
                    dispatch(new GetCityWeatherReport($city));
                }
            });
    }
}
