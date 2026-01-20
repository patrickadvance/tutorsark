<?php

namespace App\Actions\Auth\Socialite;

use Laravel\Socialite\Contracts\User;
use Laravel\Socialite\Facades\Socialite;

class GetProviderUser
{
    /**
     * Handle the incoming request to get user from socialite provider.
     *
     *
     * @param  array  $data
     */
    public function handle(string $provider, ?string $providerToken = null, ?string $providerSecret = null): User
    {
        $socialiteProvider = optional(Socialite::driver($provider))->stateless();

        if ($providerToken && $providerSecret) {
            return $socialiteProvider->userFromTokenAndSecret($providerToken, $providerSecret);
        }

        if ($providerToken) {
            return $socialiteProvider->userFromToken($providerToken);
        }

        return $socialiteProvider->user();
    }
}
