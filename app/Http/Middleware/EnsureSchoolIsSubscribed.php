<?php

namespace App\Http\Middleware;

use App\Models\Plan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchoolIsSubscribed
{
    /**
     * Allow the request through only if the school has a usable subscription.
     *
     * Without parameters → any valid subscription (active, trial, grace period).
     * With plan slug parameters → subscription must be on one of those plans.
     *
     * Usage:
     *   Route::middleware('subscribed')                         // any plan
     *   Route::middleware('subscribed:scholar')                 // scholar only
     *   Route::middleware('subscribed:scholar,prestige')        // either plan
     */
    public function handle(Request $request, Closure $next, string ...$planSlugs): Response
    {
        if (! tenancy()->initialized) {
            return $next($request);
        }

        $school = tenant();

        $qualified = empty($planSlugs)
            ? $school->subscribed()
            : $school->subscribedToPlan(...$this->resolvePlanIds($planSlugs));

        if (! $qualified) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Subscription required.'], 402);
            }

            return redirect()->route('school.subscription.required')
                ->with('error', 'An active subscription is required to access this feature.');
        }

        return $next($request);
    }

    /**
     * Resolve plan slugs to IDs, cached for the request lifetime.
     *
     * @param  string[]  $slugs
     * @return int[]
     */
    private function resolvePlanIds(array $slugs): array
    {
        return Plan::whereIn('slug', $slugs)->pluck('id')->all();
    }
}
