<?php

namespace App\Features;

use App\Models\School;

class WeatherSettings
{
    /**
     * The stored name of the feature.
     */
    public string $name = 'weather-settings';

    /**
     * Resolve the feature's initial value.
     *
     * Weather settings are enabled for all schools by default.
     * Disable per-school via the Pennant admin panel or programmatically:
     *   Feature::for($school)->deactivate(WeatherSettings::class);
     */
    public function resolve(School|null $school): bool
    {
        return true;
    }
}
