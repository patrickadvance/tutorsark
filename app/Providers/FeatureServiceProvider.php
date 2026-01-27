<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Laravel\Pennant\Feature;
use App\Features\CustomTheme;
use Illuminate\Http\Response;
use Illuminate\Support\ServiceProvider;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

class FeatureServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Feature::resolveScopeUsing(fn ($driver)  => tenant() ?? null);

        Feature::discover();
        
        EnsureFeaturesAreActive::whenInactive(
            function (Request $request, array $features) {
                return new Response(status: 403);
            }
        );

        // Feature::useMorphMap();
    }
}
