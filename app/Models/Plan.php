<?php

namespace App\Models;

use App\Concerns\HasModules;
use App\Concerns\HasUuids;
use App\Enums\BillingCycle;
use App\Modules\Central\Subscription\Policies\PlanPolicy;
use App\Models\PlanPrice;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[UsePolicy(PlanPolicy::class)]
class Plan extends Model
{
    use HasFactory, HasModules, HasUuids, SoftDeletes;

    protected $with = ['prices'];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'currency',
        'limits',
        'trial_days',
        'grace_period_days',
        'is_active',
        'is_featured',
        'sort_order',
    ];

    protected $casts = [
        'limits'      => 'array',
        'is_active'   => 'boolean',
        'is_featured' => 'boolean',
        'trial_days'        => 'integer',
        'grace_period_days' => 'integer',
        'sort_order'        => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Plan $plan) {
            if (empty($plan->slug)) {
                $plan->slug = Str::slug($plan->name);
            }
        });
    }

    // ─── Relations ──────────────────────────────────────────────────────────

    public function prices(): HasMany
    {
        return $this->hasMany(PlanPrice::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    // ─── Scopes ─────────────────────────────────────────────────────────────

    public function scopeActive(Builder $query)
    {
        return $query->where('is_active', true);
    }

    // ─── Helpers ────────────────────────────────────────────────────────────

    /**
     * Return the price for a given billing cycle.
     * Uses the loaded prices relation when available to avoid extra queries.
     */
    public function priceFor(BillingCycle $cycle): float
    {
        if ($this->relationLoaded('prices')) {
            $price = $this->prices->firstWhere('billing_cycle', $cycle);
            return $price ? (float) $price->amount : 0.0;
        }

        return (float) ($this->prices()->where('billing_cycle', $cycle->value)->value('amount') ?? 0);
    }

    /**
     * Get a usage limit value by key. Returns null if unlimited.
     */
    public function limit(string $key): ?int
    {
        $val = data_get($this->limits, $key);
        return $val !== null ? (int) $val : null;
    }

    /**
     * Calculate ends_at for a subscription given a billing cycle and start date.
     * Uses the price row's access_period when loaded, falling back to the enum default.
     */
    public function endsAt(BillingCycle $cycle, ?\Carbon\Carbon $from = null): \Carbon\Carbon
    {
        $from ??= now();

        $price = $this->relationLoaded('prices')
            ? $this->prices->firstWhere('billing_cycle', $cycle)
            : $this->prices()->where('billing_cycle', '=', $cycle->value)->first();

        $months = $price?->access_period ?? $cycle->months();

        return $from->copy()->addMonths($months);
    }
}
