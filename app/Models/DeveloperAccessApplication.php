<?php

namespace App\Models;

use App\Concerns\HasStatusTracking;
use App\Enums\DeveloperAccessApplicationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @method static Builder pending()
 * @method static Builder approved()
 * @method static Builder rejected()
 */
class DeveloperAccessApplication extends Model
{
    use HasStatusTracking;

    protected $table = 'developer_access_applications';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status'     => DeveloperAccessApplicationStatus::class,
            'status_at'  => 'datetime',
            'applied_at' => 'datetime',
            'is_active'  => 'boolean',
        ];
    }

    // ──────────────────────────────────────────────
    // Scopes
    // ──────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('status', DeveloperAccessApplicationStatus::PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', DeveloperAccessApplicationStatus::APPROVED);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', DeveloperAccessApplicationStatus::REJECTED);
    }

    // ──────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
