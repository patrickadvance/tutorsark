<?php

namespace App\Http\Controllers\Auth\Passport;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use InvalidArgumentException;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\RedirectResponse;

class AuthorizationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function redirect(Request $request): RedirectResponse
    {
        $request->session()->put('state', $state = Str::random(40));

        $query = http_build_query([
            'client_id' => config('passport.client.id'),
            'redirect_uri' => config('passport.client.redirect_uri'),
            'response_type' => 'code',
            'scope' => 'user:read orders:create',
            'state' => $state,
            'prompt' => 'consent', // "none", "consent", or "login"
        ]);

        return redirect(config('passport.authorization_endpoint') . '?' . $query);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function callback(Request $request)
    {
        $state = $request->session()->pull('state');

        throw_unless(
            strlen($state) > 0 && $state === $request->state,
            InvalidArgumentException::class,
            'Invalid state value.'
        );

        $response = Http::asForm()->post(config('passport.token_endpoint'), [
            'grant_type' => 'authorization_code',
            'client_id' => config('passport.client.id'),
            'client_secret' => config('passport.client.secret'),
            'redirect_uri' => config('passport.client.redirect_uri'),
            'code' => $request->code,
        ]);

        return $response->json();
    }
}
