<?php

namespace App\Concerns\Auth\Passport;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

trait HasPassportGrant
{
    /**
     * Find the user instance for the given username.
     */
    public function findForPassport(string $username): ?Model
    {
        return $this->where('email', $username)->first();
    }

    /**
     * Validate the password of the user for the Passport password grant.
     */
    public function validateForPassportPasswordGrant(string $password): bool
    {
        return Hash::check($password, $this->password);
    }
}
