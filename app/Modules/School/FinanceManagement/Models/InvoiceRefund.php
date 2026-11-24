<?php

namespace App\Modules\School\FinanceManagement\Models;

use App\Concerns\Auditable;
use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Models\BankAccount;
use App\Models\User;
use App\Modules\School\FinanceManagement\Enums\RefundStatus;
use App\Modules\School\FinanceManagement\Observers\InvoiceRefundObserver;
use App\Modules\School\FinanceManagement\Policies\InvoiceRefundPolicy;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[ObservedBy(InvoiceRefundObserver::class)]
#[UsePolicy(InvoiceRefundPolicy::class)]
class InvoiceRefund extends Model
{
    use Auditable, BelongsToTenant, HasStatusTracking, HasUuids, SoftDeletes;

    protected $table = 'invoice_refunds';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => RefundStatus::class,
            'status_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function isPending(): bool
    {
        return $this->status === RefundStatus::PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === RefundStatus::APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === RefundStatus::REJECTED;
    }

    public function isProcessed(): bool
    {
        return $this->status === RefundStatus::PROCESSED;
    }

    // ── Relations ─────────────────────────────────────────────────────────────

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** Student's bank account to receive the refund. */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /** School's bank account the transfer was sent from. */
    public function transferBank(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'transfer_bank_id');
    }
}
