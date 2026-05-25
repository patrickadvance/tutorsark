<?php

namespace App\Modules\School\TransportManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\PaymentManagement\Enums\PaymentStatus;
use App\Modules\School\PaymentManagement\Models\Payment;
use App\Modules\School\TransportManagement\Enums\TransportInvoiceStatus;
use App\Modules\School\TransportManagement\Policies\TransportInvoicePolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(TransportInvoicePolicy::class)]
class TransportInvoice extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount'   => 'decimal:2',
            'status'   => TransportInvoiceStatus::class,
            'due_date' => 'datetime:Y-m-d',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(TransportEnrollment::class, 'transport_enrollment_id');
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function syncStatus(): void
    {
        $this->loadMissing('payments');

        $totalPaid = $this->payments
            ->where('status', PaymentStatus::Confirmed)
            ->sum(fn ($p) => (float) $p->amount);

        $status = match (true) {
            $this->status === TransportInvoiceStatus::CANCELLED => TransportInvoiceStatus::CANCELLED,
            $totalPaid >= (float) $this->amount                 => TransportInvoiceStatus::PAID,
            $totalPaid > 0                                      => TransportInvoiceStatus::PARTIAL,
            default                                             => TransportInvoiceStatus::PENDING,
        };

        $this->updateQuietly(['status' => $status]);
    }
}
