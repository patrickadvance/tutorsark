<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasAnOwner
{
    /**
     * The user who has this social media account
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The owner of this social media account
     */
    public function owner(): BelongsTo
    {
        return $this->user();
    }
}
