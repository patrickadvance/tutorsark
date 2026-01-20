<?php

namespace App\Models\Auth\Socialite;

use App\Concerns\HasAnOwner;
use App\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SocialAccount extends Model
{
    use HasAnOwner, HasFactory, HasUuids, SoftDeletes;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var string[]|bool
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'context' => 'array',
    ];

    /**
     * Get the avatar URL with fallback.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar;
    }

    /**
     * Check if this social account belongs to a specific provider.
     */
    public function isProvider(string $provider): bool
    {
        return $this->provider === $provider;
    }
}
