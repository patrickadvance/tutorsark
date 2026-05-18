<?php

namespace App\Models;

use App\Concerns\HasStatusTracking;
use App\Enums\ScopedRoleStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ScopedRole extends Model
{
    use HasStatusTracking;

    protected $table = 'scoped_roles';

    protected $guarded = [];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'user_id'   => 'integer',
            'is_active' => 'boolean',
            'status'    => ScopedRoleStatus::class,
            'status_at' => 'datetime',
        ];
    }

    // ──────────────────────────────────────────────
    // Scopes
    // ──────────────────────────────────────────────

    /**
     * Only active (non-revoked) role assignments.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Only revoked (inactive) role assignments.
     */
    public function scopeRevoked($query)
    {
        return $query->where('is_active', false);
    }

    /**
     * Filter by a specific status.
     */
    public function scopeWithStatus($query, ScopedRoleStatus $status)
    {
        return $query->where('status', $status);
    }

    // ──────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────

    /**
     * The user who holds the role.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The Spatie role assigned in this context.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * The model (department, academic class, etc.) this role is scoped to.
     */
    public function roleable(): MorphTo
    {
        return $this->morphTo();
    }
}
