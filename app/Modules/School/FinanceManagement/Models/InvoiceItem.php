<?php

namespace App\Modules\School\FinanceManagement\Models;

use App\Concerns\Auditable;
use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\FinanceManagement\Enums\InvoiceItemCategory;
use App\Modules\School\FinanceManagement\Observers\InvoiceItemObserver;
use App\Modules\School\FinanceManagement\Policies\InvoiceItemPolicy;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[ObservedBy(InvoiceItemObserver::class)]
#[UsePolicy(InvoiceItemPolicy::class)]
class InvoiceItem extends Model
{
    use Auditable, BelongsToTenant, HasUuids, SoftDeletes;

    protected $table = 'invoice_items';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'category' => InvoiceItemCategory::class,
            'is_waived' => 'boolean',
            'discount_at' => 'datetime',
            'waived_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public function isDiscounted(): bool
    {
        return (float) $this->discount_amount > 0;
    }

    public function netAmount(): float
    {
        return max(0.0, (float) $this->total_amount - (float) $this->discount_amount);
    }

    // ── Relations ─────────────────────────────────────────────────────────────

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function itemable(): MorphTo
    {
        return $this->morphTo();
    }

    public function discountBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'discount_by');
    }

    public function waivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waived_by');
    }
}
