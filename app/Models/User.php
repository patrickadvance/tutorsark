<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Concerns\Auth\Passport\HasPassportGrant;
use App\Concerns\HasRoles;
use App\Concerns\HasSchools;
use App\Concerns\HasPermissions;
use App\Models\Scopes\SchoolScope;
use Laravel\Passport\HasApiTokens;
use App\Concerns\CanBeImpersonated;
use Illuminate\Support\Facades\URL;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passport\Contracts\OAuthenticatable;
use App\Concerns\Auth\Socialite\HasSocialAccounts;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[ScopedBy([SchoolScope::class])]
class User extends Authenticatable implements OAuthenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, 
    HasApiTokens,
    HasPassportGrant,
    Notifiable, 
    TwoFactorAuthenticatable, 
    HasSocialAccounts, 
    HasSchools, 
    CanBeImpersonated, 
    HasRoles,
    HasPermissions;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'current_school_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Create a magic link for the user.
     */
    public function createMagicLink(int $expiresInMinutes = 60): string
    {
        // Create a new magic link for the user's email
        return URL::temporarySignedRoute(
            'passwordless.login',
            now()->addMinutes($expiresInMinutes),
            ['user' => $this->email]
        );
    }
}
