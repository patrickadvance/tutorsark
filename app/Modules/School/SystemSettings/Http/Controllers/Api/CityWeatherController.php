<?php

namespace App\Modules\School\SystemSettings\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\School\SystemSettings\Http\Requests\StoreCityWeatherRequest;
use App\Modules\School\SystemSettings\Http\Requests\UpdateCityWeatherRequest;
use App\Modules\School\SystemSettings\Models\CityWeather;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CityWeatherController extends Controller
{
    /**
     * Display a listing of all city weather records.
     */
    public function index(Request $request): JsonResponse
    {
        $cities = CityWeather::orderBy('name')
            ->get()
            ->map(fn (CityWeather $c) => $c->weather_summary);

        return response()->json(['cities' => $cities]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCityWeatherRequest $request): JsonResponse
    {
        // Cities are seeded from CityEnum and managed automatically.
        return response()->json([
            'message' => 'Cities are seeded and managed automatically via CityWeatherSeeder.',
        ], 501);
    }

    /**
     * Display the specified city weather record.
     */
    public function show(CityWeather $cityWeather): JsonResponse
    {
        return response()->json(['city' => $cityWeather->weather_summary]);
    }

    /**
     * Trigger a fresh weather API pull for the specified city.
     */
    public function update(UpdateCityWeatherRequest $request, CityWeather $cityWeather): JsonResponse
    {
        $cityWeather->updateWeatherReport();
        $cityWeather->refresh();

        return response()->json([
            'message' => "Weather report refreshed for {$cityWeather->name}.",
            'city'    => $cityWeather->weather_summary,
        ]);
    }

    /**
     * Soft-delete the specified city weather record.
     */
    public function destroy(CityWeather $cityWeather): JsonResponse
    {
        $cityWeather->delete();

        return response()->json([
            'message' => "Weather data for {$cityWeather->name} has been removed.",
        ]);
    }
}
