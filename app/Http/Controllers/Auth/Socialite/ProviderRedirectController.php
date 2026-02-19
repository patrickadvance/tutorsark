<?php

namespace App\Http\Controllers\Auth\Socialite;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;

class ProviderRedirectController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, string $provider): RedirectResponse|string
    {
        // Add any addition parameters you which to have back from providers as a query string
        //  to the state parameter, it will be returned back by all providers.
        $queryString = Arr::query([
            'request_callback_url' => $request->query('callback_url', config('app.url')),
            'school' => $request->query('school'),
        ]);

        // Hash the query string you want to pass as the state parameter
        $hashedStateQuery = Hash::make($queryString);

        // Used the hash as the key to store query string in other to retrieve them later.
        Cache::put([$hashedStateQuery => $queryString], now()->addSeconds(3600));

        $toProvider = optional(Socialite::driver($provider))->with([
            'state' => $hashedStateQuery,
            'access_type' => 'offline', // Added cause of Google.
        ]);

        return $request->wantsJson() ?
            $toProvider->redirect()->getTargetUrl() :
            $toProvider->redirect();
    }
}
