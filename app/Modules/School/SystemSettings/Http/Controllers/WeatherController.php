<?php

namespace App\Modules\School\SystemSettings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\SystemSettings\Enums\CityEnum;
use App\Modules\School\SystemSettings\Models\CityWeather;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response;

class WeatherController extends Controller
{
    /**
     * Display the weather settings page for the school.
     */
    public function index(): Response
    {
        $school = tenant();

        // Build a city-name → zone lookup from CityEnum
        $zoneMap = [];
        foreach (CityEnum::byZone() as $zone => $cases) {
            foreach ($cases as $case) {
                $zoneMap[$case->value] = $zone;
            }
        }

        // All available cities with normalised weather summary + zone
        $availableCities = CityWeather::orderBy('name')
            ->get()
            ->map(fn (CityWeather $city) => array_merge(
                $city->weather_summary,
                ['zone' => $zoneMap[$city->name] ?? 'Other']
            ));

        // The IDs the school currently has active
        $selectedCities = $school->weatherReports()
            ->wherePivot('is_active', true)
            ->pluck('city_weather.id')
            ->toArray();

        return Inertia::render('school/modules/system-settings/WeatherSettings', [
            'availableCities' => $availableCities,
            'selectedCities'  => $selectedCities,
        ]);
    }

    /**
     * Update the school's active weather city selections.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'selected_cities'   => ['required', 'array', 'max:12'],
            'selected_cities.*' => ['integer', 'exists:city_weather,id'],
        ]);

        $school = tenant();

        // Sync the selected cities, ensuring is_active = true for all kept entries
        $pivotData = array_fill_keys($request->selected_cities, ['is_active' => true]);
        $school->weatherReports()->sync($pivotData);

        return redirect()
            ->route('school.system-settings.weather.index')
            ->with('message', 'Weather settings updated successfully.');
    }

    /**
     * Remove a specific city from the school's weather selection.
     */
    public function destroy(CityWeather $cityWeather): RedirectResponse
    {
        $school = tenant();

        $school->weatherReports()->detach($cityWeather->id);

        return redirect()
            ->route('school.system-settings.weather.index')
            ->with('message', "Removed {$cityWeather->name} from your weather cities.");
    }

    /**
     * JSON endpoint: active weather cities for the scrollbar ticker / widgets.
     */
    public function getCurrentWeather(): JsonResponse
    {
        $school = tenant();

        $cities = $school->weatherReports()
            ->wherePivot('is_active', true)
            ->get()
            ->map(fn (CityWeather $city) => $city->weather_summary);

        return response()->json(['cities' => $cities]);
    }

    /**
     * JSON endpoint: live weather for a geographic coordinate pair.
     */
    public function getCurrentLocationWeather(Request $request): JsonResponse
    {
        $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lon' => ['required', 'numeric', 'between:-180,180'],
        ]);

        try {

            $response = CityWeather::positionWeatherReport(
                $request->float('lat'),
                $request->float('lon')
            );

            return response()->json([
                'name'         =>  $response['name'] ?? 'Current Location',
                'country_code' =>  $response['sys']['country'] ?? '',
                'temperature'  => isset( $response['main']['temp']) ? round( $response['main']['temp'], 1) . '°C' : null,
                'feels_like'   => isset( $response['main']['feels_like']) ? round( $response['main']['feels_like'], 1) . '°C' : null,
                'description'  =>  $response['weather'][0]['description'] ?? null,
                'icon'         =>  $response['weather'][0]['icon'] ?? null,
                'main'         =>  $response['weather'][0]['main'] ?? null,
                'humidity'     =>  $response['main']['humidity'] ?? null,
                'wind_speed'   =>  $response['wind']['speed'] ?? null,
                'pressure'     =>  $response['main']['pressure'] ?? null,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch current location weather: ' . $e->getMessage()
            ], 500);
        }

        
    }
}
