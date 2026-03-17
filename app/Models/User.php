<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Concerns\Auth\Passport\HasPassportGrant;
use App\Concerns\Auth\Socialite\HasSocialAccounts;
use App\Concerns\CanBeImpersonated;
use App\Concerns\HasScopedRoles;
use App\Concerns\HasPermissions;
use App\Concerns\HasReviews;
use App\Concerns\HasRoles;
use App\Concerns\HasSchools;
use App\Concerns\SchoolAwareNotifiable;
use App\Models\Scopes\SchoolScope;
use App\Observers\UserObserver;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Modules\School\StaffManagement\Models\Department;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Laravel\Pennant\Concerns\HasFeatures;

#[ScopedBy([SchoolScope::class])]
#[ObservedBy(UserObserver::class)]
class User extends Authenticatable implements OAuthenticatable, MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use CanBeImpersonated,
        HasApiTokens,
        HasFactory,
        HasScopedRoles,
        HasPassportGrant,
        HasPermissions,
        HasRoles,
        HasSchools,
        HasSocialAccounts,
        SchoolAwareNotifiable,
        TwoFactorAuthenticatable,
        HasFeatures,
        HasReviews;

    /**
     * The attributes that are not mass assignable.
     *
     * @var array<string>
     */
    protected $guarded = [];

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
     * Check if the user is an admin.
     */
    public function isAdmin(): bool
    {
        return true; // Replace with actual admin check logic

        // Assuming there's a role or permission system in place
        // return $this->hasRole('admin') || $this->hasPermission('viewPulse');
    }

    /**
     * Create a magic link for the user.
     */
    public function createMagicLink(int $expiresInMinutes = 60): string
    {
        // Create a new magic link for the user's email
        return url(URL::temporarySignedRoute(
            'passwordless.login',
            now()->addMinutes($expiresInMinutes),
            ['user' => $this->email],
            absolute: false
        ));
    }

    /**
     * Get the avatar URL attribute or return a default if not set.
     * 
     * @return Attribute
     */
    public function avatarUrl(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ?? 'https://www.gravatar.com/avatar/?d=mp',
        );
    }

    /**
     * Get the user's profile.
     */
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    /**
     * Get the user's staff profile.
     */
    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    /**
     * Get the OAuth client applications owned by the user.
     */
    public function oauthApps(): MorphMany
    {
        return $this->morphMany(\App\Models\Auth\Passport\Client::class, 'owner');
    }

    /**
     * Departments the user belongs to (morph many-to-many).
     */
    public function departments(): MorphToMany
    {
        return $this->morphToMany(Department::class, 'departmentable')
            ->withTimestamps();
    }
}
