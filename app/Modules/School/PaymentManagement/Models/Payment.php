<?php

namespace App\Modules\School\PaymentManagement\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Models\BankAccount;
use App\Models\User;
use App\Modules\School\FeesManagement\Enums\PaymentMethod;
use App\Modules\School\PaymentManagement\Enums\PaymentStatus;
use App\Modules\School\PaymentManagement\Policies\PaymentPolicy;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(PaymentPolicy::class)]
class Payment extends Model
{
    use HasFactory, HasUuids, BelongsToTenant, SoftDeletes, HasStatusTracking;

    protected $table = 'payments';
    protected $guarded = [];

    protected static function newFactory(): Factory
    {
        return PaymentFactory::new();
    }

    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:2',
            'channel'      => PaymentMethod::class,
            'paid_at'      => 'datetime',
            'status_at'    => 'datetime',
            'gateway_data' => 'array',
            'status'       => PaymentStatus::class,
        ];
    }

    public function getRouteKeyName(): string { return 'uuid'; }

    // ── Relations ─────────────────────────────────────────────────────────────

    /** The payable model this payment is for (e.g. FeeInvoice). */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    /** The student / payer (denormalised for fast per-user reporting). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Staff member who recorded the payment. */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** The school bank account this payment was received into. */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }
}
