<?php

namespace App\Models;

use App\Concerns\HasUuids;
use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Modules\Central\Subscription\Policies\SubscriptionPolicy;
use App\Models\SubscriptionInvoice;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UsePolicy(SubscriptionPolicy::class)]
class Subscription extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'school_id',
        'plan_id',
        'prior_subscription_id',
        'status',
        'billing_cycle',
        'amount',
        'currency',
        'trial_ends_at',
        'starts_at',
        'ends_at',
        'grace_period_ends_at',
        'cancelled_at',
        'cancellation_reason',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'status'        => SubscriptionStatus::class,
        'billing_cycle' => BillingCycle::class,
        'amount'        => 'decimal:2',
        'trial_ends_at'       => 'datetime',
        'starts_at'           => 'datetime',
        'ends_at'             => 'datetime',
        'grace_period_ends_at' => 'datetime',
        'cancelled_at'        => 'datetime',
    ];

    // ─── Relations ──────────────────────────────────────────────────────────

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SubscriptionInvoice::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // ─── Scopes ─────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->whereIn('status', [
            SubscriptionStatus::TRIAL->value,
            SubscriptionStatus::ACTIVE->value,
        ]);
    }

    // ─── Helpers ────────────────────────────────────────────────────────────

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function isOnTrial(): bool
    {
        return $this->status === SubscriptionStatus::TRIAL
            && $this->trial_ends_at?->isFuture();
    }

    /**
     * Whether the subscription is in a grace period (past_due but not yet expired).
     */
    public function isInGracePeriod(): bool
    {
        return $this->status === SubscriptionStatus::PAST_DUE
            && $this->grace_period_ends_at?->isFuture();
    }

    /**
     * Whether the subscription is usable (active, trial, or within grace period).
     */
    public function isUsable(): bool
    {
        return $this->isActive() || $this->isOnTrial() || $this->isInGracePeriod();
    }
}
