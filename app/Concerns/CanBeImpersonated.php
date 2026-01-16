<?php

namespace App\Concerns;

use App\Models\School;
use Stancl\Tenancy\Database\Models\ImpersonationToken;

trait CanBeImpersonated
{
    /**
     * Generate an impersonation token for this user in the given school.
     *
     * @param  \App\Models\School  $school
     * @param  string  $redirectUrl
     * @param  string  $authGuard
     * @return \Stancl\Tenancy\Database\Models\ImpersonationToken
     */
    public function generateImpersonationToken(
        School $school,
        string $redirectUrl = '/dashboard',
        string $authGuard = 'web'
    ): ImpersonationToken {
        // Ensure the user belongs to the school
        if (!$this->schools()->where('schools.id', $school->id)->exists()) {
            throw new \Exception('User does not belong to this school.');
        }

        return tenancy()->impersonate($school, $this->id, $redirectUrl, $authGuard);
    }

    /**
     * Get the impersonation URL for this user in the given school.
     *
     * @param  \App\Models\School  $school
     * @param  string  $redirectUrl
     * @return string|null
     */
    public function getImpersonationUrl(School $school, string $redirectUrl = '/dashboard'): ?string
    {
        $domain = $school->domains()->first();

        if (!$domain) {
            return null;
        }

        $token = $this->generateImpersonationToken($school, $redirectUrl);
        $protocol = request()->secure() ? 'https' : 'http';

        return "{$protocol}://{$domain->domain}/impersonate/{$token->token}";
    }

    /**
     * Check if the user can be impersonated in the given school.
     *
     * @param  \App\Models\School  $school
     * @return bool
     */
    public function canBeImpersonatedIn(School $school): bool
    {
        return $this->schools()->where('schools.id', $school->id)->exists();
    }
}
