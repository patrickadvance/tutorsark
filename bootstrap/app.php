<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Application;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\PreventAccessFromSchoolDomains;
use Stancl\Tenancy\Middleware\InitializeTenancyByRequestData;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // web: __DIR__.'/../routes/web.php',
        // api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        using: function (Application $app) {

            foreach (config('tenancy.central_domains') as $domain) {

                Route::prefix('api')
                    ->domain($domain)
                    ->middleware([
                        'api',
                        PreventAccessFromSchoolDomains::class,
                        // InitializeTenancyByRequestData::class,
                    ])
                    // ->namespace($this->namespace)
                    ->group(base_path('routes/api.php'));

                Route::middleware([
                    'web',
                    PreventAccessFromSchoolDomains::class,
                ])
                    ->domain($domain)
                    // ->namespace($this->namespace)
                    ->group(base_path('routes/web.php'));
            }
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->group('universal', []);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
