<?php

namespace App\Http\Middleware;

use App\Enums\SubscriptionStatus;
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
        $schoolId = tenant('id') ?? $request->route('school_id');

        if ($schoolId) {
            $now = now();

            $usable = Subscription::query()
                ->where('school_id', $schoolId)
                ->where(function ($q) use ($now) {
                    $q->whereIn('status', [
                        SubscriptionStatus::ACTIVE->value,
                        SubscriptionStatus::TRIAL->value,
                    ])
                    ->where('ends_at', '>', $now)
                    ->orWhere(function ($q) use ($now) {
                        $q->where('status', SubscriptionStatus::PAST_DUE->value)
                          ->where('grace_period_ends_at', '>', $now);
                    });
                })
                ->exists();

            if (! $usable) {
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
