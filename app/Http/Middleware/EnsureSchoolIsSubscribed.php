<?php

namespace App\Http\Middleware;

use App\Enums\SubscriptionStatus;
use App\Models\School;
use App\Models\Subscription;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchoolIsSubscribed
{
    /**
     * Allow the request through only if the school has a usable subscription:
     * active, trial (within ends_at), or past_due within the grace period.
     * SyncSubscriptionStatus runs before this and keeps the status current.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (tenancy()->initialized) {

            if (! tenant()->subscribed()) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Subscription required.'], 402);
                }

                return redirect()->route('school.subscription.required')
                    ->with('error', 'An active subscription is required to access this feature.');
            }
        }

        return $next($request);
    }
}
