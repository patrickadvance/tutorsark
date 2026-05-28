<?php

namespace App\Modules\School\PaymentManagement\Models;

use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\PaymentManagement\Enums\InvoiceStatus;
use App\Modules\School\PaymentManagement\Enums\InvoiceType;
use App\Modules\School\PaymentManagement\Models\InvoiceItem;
use App\Modules\School\PaymentManagement\Models\InvoiceRefund;
use App\Modules\School\PaymentManagement\Observers\InvoiceObserver;
use App\Modules\School\PaymentManagement\Policies\InvoicePolicy;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[ObservedBy(InvoiceObserver::class)]
#[UsePolicy(InvoicePolicy::class)]
class Invoice extends Model
{
    use HasUuids, SoftDeletes, BelongsToTenant;

    protected $table  = 'invoices';
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status'   => InvoiceStatus::class,
            'type'     => InvoiceType::class,
            'due_date' => 'date:Y-m-d',
        ];
    }

    public function getRouteKeyName(): string { return 'uuid'; }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Recompute subtotal / discount_total / total from active invoice items,
     * then persist and re-sync status.
     */
    public function recalculateTotals(): void
    {
        $items  = $this->invoiceItems()->withoutTrashed()->get();
        $active = $items->filter(fn ($item) => ! $item->is_waived);

        $this->subtotal       = $active->sum(fn ($i) => (float) $i->total_amount);
        $this->discount_total = $active->sum(fn ($i) => (float) $i->discount_amount);
        $this->total          = max(0, (float) $this->subtotal - (float) $this->discount_total);
        $this->saveQuietly();

        $this->syncStatus();
    }

    /**
     * Recompute balance and status from confirmed payments (minus refunds for
     * school_fee invoices). Persists quietly.
     */
    public function syncStatus(): void
    {
        // Always force-reload to prevent stale in-memory relation snapshots
        // from a previous eager-load producing incorrect balances.
        $this->load('payments', 'refunds');

        $confirmed = $this->payments
            ->filter(fn ($p) => $p->status->value === 'confirmed')
            ->sum(fn ($p) => (float) $p->amount);

        // Subtract approved/processed refunds for any invoice type.
        $refunded = $this->refunds
            ->filter(fn ($r) => in_array($r->status->value, ['approved', 'processed']))
            ->sum(fn ($r) => (float) $r->amount);

        $netPaid       = max(0.0, $confirmed - $refunded);
        $this->balance = max(0.0, (float) $this->total - $netPaid);

        $currentStatus = $this->status;

        if ($currentStatus === InvoiceStatus::CANCELLED) {
            $this->saveQuietly();
            return;
        }

        $this->status = match (true) {
            $this->balance <= 0 => InvoiceStatus::PAID,
            $netPaid > 0        => InvoiceStatus::PARTIAL,
            default             => InvoiceStatus::PENDING,
        };

        // Use save() (not saveQuietly) so the InvoiceObserver::updated() fires
        // and can trigger side effects such as auto-confirming transport enrollments.
        $this->save();
    }

    public function isSchoolFee(): bool   { return $this->type === InvoiceType::SCHOOL_FEE; }
    public function isTransport(): bool   { return $this->type === InvoiceType::TRANSPORT; }
    public function isCancelled(): bool   { return $this->status === InvoiceStatus::CANCELLED; }
    public function isPaid(): bool        { return $this->status === InvoiceStatus::PAID; }

    // ── Relations ─────────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments()
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /** All refund requests against this invoice (any invoice type). */
    public function refunds(): HasMany
    {
        return $this->hasMany(InvoiceRefund::class);
    }
}
