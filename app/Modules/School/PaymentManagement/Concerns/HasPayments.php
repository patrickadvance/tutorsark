<?php

namespace App\Modules\School\PaymentManagement\Concerns;

use App\Modules\School\PaymentManagement\Enums\PaymentStatus;
use App\Modules\School\PaymentManagement\Models\Payment;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasPayments
{
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')->orderByDesc('created_at');
    }

    public function confirmedPayments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')
            ->where('status', PaymentStatus::Confirmed);
    }

    public function pendingPayments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')
            ->where('status', PaymentStatus::Pending);
    }

    public function hasPendingPayment(): bool
    {
        return $this->pendingPayments()->exists();
    }

    public function hasConfirmedPayment(): bool
    {
        return $this->confirmedPayments()->exists();
    }
}
