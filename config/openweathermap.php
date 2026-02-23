<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OpenWeatherMap API
    |--------------------------------------------------------------------------
    |
    | Configuration for the OpenWeatherMap REST API (free tier).
    | Sign up at https://openweathermap.org/api to obtain a key.
    |
    | Free-tier limits: 60 calls/minute · 1,000,000 calls/month.
    |
    */

    'api_key' => env('OPENWEATHERMAP_API_KEY'),

    'base_url' => env('OPENWEATHERMAP_BASE_URL', 'https://api.openweathermap.org/data/2.5'),

    'weather_endpoint' => env('OPENWEATHERMAP_WEATHER_ENDPOINT', 'https://api.openweathermap.org/data/2.5/weather'),

    /*
    |--------------------------------------------------------------------------
    | Default Units
    |--------------------------------------------------------------------------
    |
    | Temperature unit system used when none is specified by the caller.
    | Accepted values: "metric" (°C), "imperial" (°F), "standard" (K).
    |
    */

    'units' => env('OPENWEATHERMAP_UNITS', 'metric'),

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Responses are cached via Laravel's cache layer to stay well within the
    | free-tier rate limit.  TTL is in seconds (default: 10 minutes).
    |
    */

    'cache_ttl' => (int) env('OPENWEATHERMAP_CACHE_TTL', 600),

    'cache_store' => env('OPENWEATHERMAP_CACHE_STORE', null), // null = default store

    /*
    |--------------------------------------------------------------------------
    | Default Cities (Weather Ticker)
    |--------------------------------------------------------------------------
    |
    | Cities displayed in the scrolling weather ticker in the app shell.
    | Override OPENWEATHERMAP_DEFAULT_CITIES as a comma-separated list.
    |
    */

    'default_cities' => array_filter(
        array_map(
            'trim',
            explode(
                ',', 
                env('OPENWEATHERMAP_DEFAULT_CITIES', 
                'Lagos,Abuja,Port Harcourt,Kano,Ibadan,Benin City,Enugu,Kaduna,Jos,Calabar'
                )
            )
        )
    ),

];
