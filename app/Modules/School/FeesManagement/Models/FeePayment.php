<?php

namespace App\Modules\School\FeesManagement\Models;

use App\Concerns\HasUuids;
use App\Models\BankAccount;
use App\Models\User;
use App\Modules\School\FeesManagement\Enums\PaymentMethod;
use App\Modules\School\FeesManagement\Policies\FeePaymentPolicy;
use Database\Factories\FeePaymentFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(FeePaymentPolicy::class)]
class FeePayment extends Model
{
    use HasFactory, HasUuids, BelongsToTenant;

    protected $table = 'fee_payments';
    protected $guarded = [];

    protected static function newFactory(): Factory
    {
        return FeePaymentFactory::new();
    }

    protected function casts(): array
    {
        return [
            'amount'         => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'payment_date'   => 'date',
        ];
    }

    public function getRouteKeyName(): string { return 'uuid'; }

    // ── Relations ────────────────────────────────────────────────────────────

    /** The invoice this payment is settling. */
    public function feeInvoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class);
    }

    /** The student (debt owner — denormalised for fast queries). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Staff member who entered the payment into the system. */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** The school bank account this payment was made to. */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    // TODO: FeeRefund model — each payment can have multiple refund records
}
