<?php

namespace App\Jobs;

use App\Models\School;
use App\Modules\School\SystemSettings\Models\CityWeather;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AttachDefaultWeatherCitiesToSchool implements ShouldQueue
{
    use Queueable;

    public function __construct(protected School $school) {}

    public function handle(): void
    {
        $defaultCityNames = config('openweathermap.default_cities', []);

        if (empty($defaultCityNames)) {
            return;
        }

        $cities = CityWeather::whereIn('name', $defaultCityNames)
            ->take(12)
            ->get();

        if ($cities->isEmpty()) {
            return;
        }

        $pivotData = $cities->mapWithKeys(
            fn (CityWeather $city) => [$city->id => ['is_active' => true]]
        )->all();

        $this->school->weatherReports()->syncWithoutDetaching($pivotData);
    }
}
