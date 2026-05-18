<?php

namespace App\Providers;

use App\Concerns\ChecksModuleSubscription;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Pennant\Feature;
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
                // Check if the inactive feature is a module gated by subscription plan.
                $moduleFeature = collect($features)->first(
                    fn ($f) => is_string($f) && in_array(ChecksModuleSubscription::class, class_uses_recursive($f))
                );

                if ($moduleFeature) {
                    // Extract the module name from the feature class.
                    $slug       = (new $moduleFeature)->name;
                    // Convert slug to a human-readable module name.
                    $moduleName = Str::headline($slug);
                    // Get the subscription plans that include this module.
                    $requiredPlans = Plan::whereHas('modules', fn ($q) => $q->where('slug', $slug))
                        ->orderBy('created_at')
                        ->pluck('name')
                        ->toArray();
                    // Get the current school and its subscription plan to provide context on the module unavailability.
                    $school = tenant();
                    /** @var \App\Models\School $school */
                    $currentPlan = $school?->subscriptions()->valid()
                        ->with('plan:id,name')
                        ->first()?->plan?->name;
                    $scheme     = config('app.secure') ? 'https' : 'http';
                    $pricingUrl = $scheme . '://' . config('app.domain') . '/pricing';

                    // Render a custom Inertia page explaining the module is unavailable due to subscription plan limitations.
                    return Inertia::render('school/ModuleUnavailable', [
                        'module'        => $moduleName,
                        'currentPlan'   => $currentPlan,
                        'requiredPlans' => $requiredPlans,
                        'pricingUrl'    => $pricingUrl,
                    ]);
                }

                // For non-module features, return a generic 403 response.
                return abort(403, 'This feature is not available.');
            }
        );

        // Feature::useMorphMap();
    }
}
