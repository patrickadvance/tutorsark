<?php

namespace App\Models;

use App\Enums\BillingCycle;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanPrice extends Model
{
    protected $fillable = [
        'plan_id',
        'billing_cycle',
        'amount',
        'access_period',
        'is_active',
    ];

    protected $casts = [
        'amount'        => 'decimal:2',
        'access_period' => 'integer',
        'billing_cycle' => BillingCycle::class,
        'is_active'     => 'boolean',
    ];

    protected $appends = ['percentage_saved'];

    // ─── Relations ──────────────────────────────────────────────────────────

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    // ─── Accessors ──────────────────────────────────────────────────────────

    /**
     * Percentage saved compared to the equivalent monthly cost.
     * Returns 0 for monthly prices or when monthly price is unavailable.
     */
    protected function percentageSaved(): Attribute
    {
        return Attribute::get(function () {
            if ($this->billing_cycle === BillingCycle::MONTHLY) {
                return 0.0;
            }

            $months = match ($this->billing_cycle) {
                BillingCycle::TERMLY => 4,
                BillingCycle::ANNUAL => 12,
                default              => 1,
            };

            $monthly = $this->relationLoaded('plan')
                ? $this->plan->prices->firstWhere('billing_cycle', BillingCycle::MONTHLY)?->amount
                : $this->plan()->first()?->prices->firstWhere('billing_cycle', BillingCycle::MONTHLY)?->amount;

            if (!$monthly || (float) $monthly === 0.0) {
                return 0.0;
            }

            return round(100 - ((float) $this->amount / ((float) $monthly * $months)) * 100, 1);
        });
    }
}
