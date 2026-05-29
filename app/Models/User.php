<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Concerns\Auth\Passport\HasPassportGrant;
use App\Concerns\Auth\Socialite\HasSocialAccounts;
use App\Concerns\CanBeImpersonated;
use App\Concerns\HasProfiles;
use App\Concerns\HasScopedRoles;
use App\Concerns\HasPermissions;
use App\Concerns\HasReviews;
use App\Concerns\HasRoles;
use App\Concerns\HasSchools;
use App\Enums\SchoolRole;
use App\Concerns\SchoolAwareNotifiable;
use NotificationChannels\WebPush\HasPushSubscriptions;
use App\Models\Scopes\SchoolScope;
use App\Observers\UserObserver;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Modules\School\StaffManagement\Models\Department;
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
        HasProfiles,
        HasScopedRoles,
        HasPassportGrant,
        HasPermissions,
        HasPushSubscriptions,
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
            'email_verified_at'    => 'datetime',
            'password'             => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_platform_staff'    => 'boolean',
        ];
    }

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'avatar',
    ];

    /**
     * Determine whether the user holds any teaching role.
     */
    public function isTeacher(): bool
    {
        return $this->hasAnyRole([
            SchoolRole::DIVISION_HEAD->value,
            SchoolRole::CLASS_TEACHER->value,
            SchoolRole::SUBJECT_HEAD->value,
            SchoolRole::SUBJECT_TEACHER->value,
            SchoolRole::ASSISTANT_CLASS_TEACHER->value,
        ]);
    }

    /**
     * Check if the user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole(SchoolRole::ADMIN->value);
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
    public function avatar(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->loadMissing('profile')->profile?->avatar
                ?? $value
                ?? 'https://www.gravatar.com/avatar/?d=mp',
        );
    }

    /**
     * Get the OAuth client applications owned by the user.
     */
    public function addresses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Address::class);
    }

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
