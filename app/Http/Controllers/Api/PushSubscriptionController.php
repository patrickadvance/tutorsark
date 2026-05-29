<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    /**
     * Store or update a push subscription for the authenticated user.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint'                          => ['required', 'url', 'max:500'],
            'keys.p256dh'                       => ['required', 'string', 'max:500'],
            'keys.auth'                         => ['required', 'string', 'max:500'],
        ]);

        $request->user()->updatePushSubscription(
            endpoint: $validated['endpoint'],
            key: $validated['keys']['p256dh'],
            token: $validated['keys']['auth'],
            contentEncoding: 'aesgcm',
        );

        return response()->json(['message' => 'Subscribed to push notifications.'], 201);
    }

    /**
     * Remove the push subscription for the authenticated user.
     */
    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:500'],
        ]);

        $request->user()->deletePushSubscription($validated['endpoint']);

        return response()->json(['message' => 'Unsubscribed from push notifications.'], 200);
    }

    /**
     * Return the VAPID public key so the frontend can subscribe.
     */
    public function vapidPublicKey(): JsonResponse
    {
        return response()->json([
            'key' => config('webpush.vapid.public_key'),
        ]);
    }
}
