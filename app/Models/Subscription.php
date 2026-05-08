<?php

namespace App\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasSubscriptionHelpers;
use App\Concerns\HasSubscriptionScopes;
use App\Concerns\HasUuids;
use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\SubscriptionInvoice;
use App\Modules\Central\Subscription\Policies\SubscriptionPolicy;
use App\Observers\SubscriptionObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(SubscriptionObserver::class)]
#[UsePolicy(SubscriptionPolicy::class)]
class Subscription extends Model
{
    use HasFactory, HasStatusTracking, HasSubscriptionHelpers, HasSubscriptionScopes, HasUuids, SoftDeletes;

    protected $fillable = [
        'school_id',
        'plan_id',
        'prior_subscription_id',
        'status',
        'status_by',
        'status_at',
        'billing_cycle',
        'auto_renew',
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
        'status_at'     => 'datetime',
        'billing_cycle' => BillingCycle::class,
        'auto_renew'    => 'boolean',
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
}
