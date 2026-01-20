<?php

namespace App\Models\Auth\Passport;

use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Laravel\Passport\Client as PassportClient;

class Client extends PassportClient implements AuthorizableContract
{
    use Authorizable;

    /**
     * Default Guard namespace for roles and permissions check by spatie.be.
     *
     * @var string
     */
    public $guard_name = 'web';

    /**
     * Determine if the client supports device flow.
     */
    public function supportsDeviceFlow(): bool
    {
        // Check if the 'device_code' grant type is included in the client's grant types
        return $this->hasGrantType('urn:ietf:params:oauth:grant-type:device_code');
    }

    /**
     * Determine if the client should skip the authorization prompt.
     *
     * @param  \Laravel\Passport\Scope[]  $scopes
     */
    public function skipsAuthorization(Authenticatable $user, array $scopes): bool
    {
        return $this->firstParty();
    }
}
