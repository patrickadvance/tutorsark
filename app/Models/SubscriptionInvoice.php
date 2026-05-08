<?php

namespace App\Models;

use App\Concerns\HasUuids;
use App\Enums\ChargeType;
use App\Enums\InvoiceStatus;
use App\Modules\Central\Subscription\Policies\SubscriptionInvoicePolicy;
use App\Observers\SubscriptionInvoiceObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

#[ObservedBy(SubscriptionInvoiceObserver::class)]
#[UsePolicy(SubscriptionInvoicePolicy::class)]
class SubscriptionInvoice extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'subscription_id',
        'prior_subscription_id',
        'school_id',
        'charge_type',
        'term_uuid',
        'invoice_number',
        'status',
        'subtotal',
        'discount',
        'total',
        'currency',
        'due_date',
        'paid_at',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'status'      => InvoiceStatus::class,
        'charge_type' => ChargeType::class,
        'subtotal'    => 'decimal:2',
        'discount'    => 'decimal:2',
        'total'       => 'decimal:2',
        'due_date'    => 'datetime',
        'paid_at'     => 'datetime',
    ];

    // ─── Relations ──────────────────────────────────────────────────────────

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function priorSubscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'prior_subscription_id');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class, 'invoice_id');
    }

    // ─── Scopes ─────────────────────────────────────────────────────────────

    public function scopePending(Builder $query)
    {
        return $query->where('status', InvoiceStatus::PENDING->value);
    }

    public function scopeOverdue(Builder $query)
    {
        return $query->where('status', InvoiceStatus::OVERDUE->value);
    }

    // ─── Helpers ────────────────────────────────────────────────────────────

    public static function generateNumber(): string
    {
        $year  = now()->format('Y');
        $month = now()->format('m');
        $last  = DB::table('subscription_invoices')->whereYear('created_at', $year)->count() + 1;

        return sprintf('INV-%s%s-%04d', $year, $month, $last);
    }
}
