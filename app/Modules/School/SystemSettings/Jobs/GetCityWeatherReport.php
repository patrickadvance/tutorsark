<?php

namespace App\Modules\School\SystemSettings\Jobs;

use App\Modules\School\SystemSettings\Models\CityWeather;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GetCityWeatherReport implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public CityWeather $cityWeather
    ){}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->cityWeather->updateWeatherReport();
    }
}
