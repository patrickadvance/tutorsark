<?php

namespace App\Modules\School\FeesManagement\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Models\BankAccount;
use App\Models\User;
use App\Modules\School\FeesManagement\Enums\FeeRefundStatus;
use App\Modules\School\FeesManagement\Policies\FeeRefundPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(FeeRefundPolicy::class)]
class FeeRefund extends Model
{
    use HasUuids, SoftDeletes, BelongsToTenant, HasStatusTracking;

    protected $table = 'fee_refunds';
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount'    => 'decimal:2',
            'status'    => FeeRefundStatus::class,
            'status_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string { return 'uuid'; }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public function isPending(): bool    { return $this->status === FeeRefundStatus::PENDING; }
    public function isApproved(): bool   { return $this->status === FeeRefundStatus::APPROVED; }
    public function isRejected(): bool   { return $this->status === FeeRefundStatus::REJECTED; }
    public function isProcessed(): bool  { return $this->status === FeeRefundStatus::PROCESSED; }

    // ── Relations ─────────────────────────────────────────────────────────────

    public function feeInvoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /** The school's bank account the transfer was made from. */
    public function transferBank(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'transfer_bank_id');
    }
}
