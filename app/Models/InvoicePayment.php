<?php

namespace App\Models;

use App\Enums\InvoicePaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoicePayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'amount',
        'currency',
        'channel',
        'status',
        'reference',
        'paystack_data',
        'paid_at',
        'created_by',
    ];

    protected $casts = [
        'amount'        => 'decimal:2',
        'paystack_data' => 'array',
        'paid_at'       => 'datetime',
        'status'        => InvoicePaymentStatus::class,
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'invoice_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
