<?php

namespace App\Modules\School\UserManagement\Models;

use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\UserManagement\Policies\UserInvitationPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(UserInvitationPolicy::class)]
class UserInvitation extends Model
{
    /** @use HasFactory<\Database\Factories\UserInvitationFactory> */
    use HasFactory, SoftDeletes, BelongsToTenant, HasUuids;

    protected $fillable = [
        'uuid',
        'email',
        'name',
        'token',
        'status',
        'invited_by',
        'message',
        'expires_at',
        'status_at',
        'status_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'status_at'  => 'datetime',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * The user who last changed the status (admin for cancellations,
     * authenticated user for acceptances, null for anonymous declines).
     */
    public function actioner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_by');
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isAccepted(): bool
    {
        return $this->status === 'accepted';
    }

    public function isDeclined(): bool
    {
        return $this->status === 'declined';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast() && $this->isPending();
    }

    public function getFormattedStatusAttribute(): string
    {
        return ucfirst($this->status);
    }
}
