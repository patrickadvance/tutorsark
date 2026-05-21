<?php

namespace App\Modules\School\FeesManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\PaymentManagement\Enums\PaymentStatus;
use App\Modules\School\PaymentManagement\Models\Payment;
use App\Models\User;
use App\Modules\School\FeesManagement\Enums\FeeInvoiceStatus;
use App\Modules\School\FeesManagement\Enums\FeeRefundStatus;
use App\Modules\School\FeesManagement\Observers\FeeInvoiceObserver;
use App\Modules\School\FeesManagement\Policies\FeeInvoicePolicy;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Database\Factories\FeeInvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[ObservedBy(FeeInvoiceObserver::class)]
#[UsePolicy(FeeInvoicePolicy::class)]
class FeeInvoice extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

    protected $table = 'fee_invoices';
    protected $guarded = [];

    protected static function newFactory(): Factory
    {
        return FeeInvoiceFactory::new();
    }

    protected function casts(): array
    {
        return [
            'status'   => FeeInvoiceStatus::class,
            'due_date' => 'datetime:Y-m-d',
        ];
    }

    public function getRouteKeyName(): string { return 'uuid'; }

    // ── Computed ──────────────────────────────────────────────────────────────

    /**
     * Total amount charged: sum of non-waived fee lines (after discounts).
     */
    protected function totalCharged(): Attribute
    {
        return Attribute::get(function () {
            return $this->studentFees->filter(fn ($f) => ! $f->is_waived)
                ->sum(fn ($f) => bcsub($f->amount, $f->discount_amount, 2));
        });
    }

    /**
     * Total amount paid minus any approved/processed refunds.
     */
    protected function totalPaid(): Attribute
    {
        return Attribute::get(function () {
            $paid = $this->payments
                ->filter(fn ($p) => $p->status === PaymentStatus::Confirmed)
                ->sum(fn ($p) => $p->amount);
            $refunded = $this->refunds
                ->filter(fn ($r) => in_array($r->status, [FeeRefundStatus::APPROVED, FeeRefundStatus::PROCESSED]))
                ->sum(fn ($r) => $r->amount);

            return bcsub((string) $paid, (string) $refunded, 2);
        });
    }

    /**
     * Overpaid amount = total paid - total charged (positive means overpaid).
     */
    protected function overpaidAmount(): Attribute
    {
        return Attribute::get(fn () => max('0.00', bcsub($this->totalPaid, $this->totalCharged, 2)));
    }

    /**
     * Outstanding balance = total charged - total paid.
     */
    protected function balance(): Attribute
    {
        return Attribute::get(fn () => bcsub($this->totalCharged, $this->totalPaid, 2));
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Recalculate and persist the invoice status based on current
     * student fees, payments, and refunds.
     * Always reload all three relationships before computing.
     */
    public function syncStatus(): void
    {
        $this->load('studentFees', 'payments', 'refunds');

        $totalPaid    = (float) $this->totalPaid;
        $totalCharged = (float) $this->totalCharged;
        $balance      = (float) $this->balance;

        if ($totalCharged === 0.0 && $this->studentFees->isNotEmpty()) {
            // All fee lines have been waived — nothing owed, treat as paid.
            $status = FeeInvoiceStatus::PAID;
        } elseif ($totalCharged > 0 && $balance <= 0) {
            $status = FeeInvoiceStatus::PAID;
        } elseif ($totalPaid > 0) {
            $status = FeeInvoiceStatus::PARTIAL;
        } else {
            $status = FeeInvoiceStatus::PENDING;
        }

        $this->updateQuietly(['status' => $status]);
    }

    // ── Relations ─────────────────────────────────────────────────────────────

    /** The student (debt owner). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The enrollment that this invoice was generated for. */
    public function academicStudent(): BelongsTo
    {
        return $this->belongsTo(AcademicStudent::class);
    }

    /** The academic session. */
    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    /** The term this invoice covers. */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /** Individual fee line items (tuition, dev levy, etc.) for this invoice. */
    public function studentFees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }

    /** All payments made against this invoice. */
    public function payments()
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /** Refunds issued against this invoice. */
    public function refunds(): HasMany
    {
        return $this->hasMany(FeeRefund::class);
    }
}
