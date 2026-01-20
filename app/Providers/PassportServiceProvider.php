<?php

namespace App\Providers;

use Inertia\Inertia;
use Carbon\CarbonInterval;
use Laravel\Passport\Passport;
use App\Models\Auth\Passport\Token;
use App\Models\Auth\Passport\Client;
use App\Models\Auth\Passport\AuthCode;
use Illuminate\Support\ServiceProvider;
use App\Models\Auth\Passport\DeviceCode;
use App\Models\Auth\Passport\RefreshToken;

class PassportServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Passport::ignoreMigrations();

        // Passport::ignoreRoutes();
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Enable Passport grant types
        // Passport::enableImplicitGrant(); // Not Recommended
        // Passport::enablePasswordGrant();
        // Passport::enableImplicitGrant();

        // Load Passport keys from the storage directory
        Passport::loadKeysFrom(__DIR__.'/../../storage');

        // Set token expiration times
        Passport::tokensExpireIn(now()->addMonth());
        Passport::refreshTokensExpireIn(now()->addMonths(6));
        Passport::personalAccessTokensExpireIn(now()->addYear());

        // Use custom models for Passport
        Passport::useTokenModel(Token::class);
        Passport::useRefreshTokenModel(RefreshToken::class);
        Passport::useAuthCodeModel(AuthCode::class);
        Passport::useClientModel(Client::class);
        Passport::useDeviceCodeModel(DeviceCode::class);

        // Define scopes and default scopes
        Passport::tokensCan(config('passport.scopes'));
        Passport::defaultScopes(config('passport.default_scopes'));

        // Set custom cookie name for Passport
        Passport::cookie(config('passport.cookie_name'));

        // Customizing Passport views with Inertia.js
        Passport::authorizationView(
            fn ($parameters) => Inertia::render('auth/oauth/Authorize', [
                'request' => $parameters['request'],
                'authToken' => $parameters['authToken'],
                'client' => $parameters['client'],
                'user' => $parameters['user'],
                'scopes' => $parameters['scopes'],
                'csrfToken' => csrf_token(),
            ])
        );
        Passport::deviceUserCodeView(
            fn ($parameters) => Inertia::render('auth/oauth/device/UserCode')
        );
        Passport::deviceAuthorizationView(
            fn ($parameters) => Inertia::render('auth/oauth/device/Authorize', [
                'request' => $parameters['request'],
                'authToken' => $parameters['authToken'],
                'client' => $parameters['client'],
                'user' => $parameters['user'],
                'scopes' => $parameters['scopes'],
                'csrfToken' => csrf_token(),
            ])
        );
    }
}
