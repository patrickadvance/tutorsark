<?php

namespace App\Concerns\Auth\Socialite;

use App\Models\Auth\Socialite\SocialAccount;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasSocialAccounts
{
    /**
     * Get the model's social accounts.
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /**
     * Check if model has a social account with the given provider.
     */
    public function hasSocialAccount(string $provider): bool
    {
        return $this->socialAccounts()->where('provider', $provider)->exists();
    }

    /**
     * Get social account for a specific provider.
     */
    public function getSocialAccount(string $provider): ?SocialAccount
    {
        return $this->socialAccounts()->where('provider', $provider)->first();
    }
}
