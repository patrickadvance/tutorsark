<?php

namespace App\Modules\School\SystemSettings\Models;

use App\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Http;

class CityWeather extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'report' => 'array',
    ];

    /**
     * The attributes that are not mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * Route model binding uses UUID (names contain spaces/hyphens).
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Return a normalized, frontend-ready summary of the weather report.
     * Temperature is already in Celsius because we request units=metric.
     */
    public function getWeatherSummaryAttribute(): array
    {
        $r = $this->report ?? [];

        return [
            'id'          => $this->id,
            'uuid'        => $this->uuid,
            'name'        => $this->name,
            'country_code' => $this->country_code,
            'zone'        => $this->zone ?? null,
            'temperature' => isset($r['main']['temp'])
                ? round($r['main']['temp'], 1) . '°C'
                : null,
            'feels_like'  => isset($r['main']['feels_like'])
                ? round($r['main']['feels_like'], 1) . '°C'
                : null,
            'temp_min'    => isset($r['main']['temp_min'])
                ? round($r['main']['temp_min'], 1) . '°C'
                : null,
            'temp_max'    => isset($r['main']['temp_max'])
                ? round($r['main']['temp_max'], 1) . '°C'
                : null,
            'description' => $r['weather'][0]['description'] ?? null,
            'icon'        => $r['weather'][0]['icon'] ?? null,
            'main'        => $r['weather'][0]['main'] ?? null,
            'humidity'    => $r['main']['humidity'] ?? null,
            'pressure'    => $r['main']['pressure'] ?? null,
            'wind_speed'  => $r['wind']['speed'] ?? null,
            'wind_deg'    => $r['wind']['deg'] ?? null,
            'visibility'  => isset($r['visibility'])
                ? round($r['visibility'] / 1000, 1)
                : null,
            'clouds'      => $r['clouds']['all'] ?? null,
            'last_updated' => $this->updated_at?->diffForHumans(),
        ];
    }

    /**
     * Call the weather API for a geographic position (lat/lng).
     */
    public static function positionWeatherReport(float $lat, float $lng): array
    {
        return Http::get(config('openweathermap.weather_endpoint'), [
            'lat'   => $lat,
            'lng'   => $lng,
            'appid' => config('openweathermap.api_key'),
            'units' => config('openweathermap.units', 'metric'),
        ])->json();
    }

    /**
     * Fetch fresh weather data for this city from OpenWeatherMap
     * and persist it. Always uses metric units (Celsius).
     */
    public function updateWeatherReport(): static
    {
        $report = Http::get(config('openweathermap.weather_endpoint'), [
            'q'     => $this->name . ',' . $this->country_code,
            'appid' => config('openweathermap.api_key'),
            'units' => config('openweathermap.units', 'metric'),
        ])->json();

        $this->update(['report' => $report]);

        return $this;
    }
}
