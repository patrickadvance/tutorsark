<?php

namespace App\Modules\School\LibraryManagement\Models;

use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\LibraryManagement\Enums\LoanStatus;
use App\Modules\School\LibraryManagement\Observers\BookLoanObserver;
use App\Modules\School\LibraryManagement\Policies\BookLoanPolicy;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(BookLoanPolicy::class)]
#[ObservedBy(BookLoanObserver::class)]
class BookLoan extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => LoanStatus::class,
            'issued_at' => 'datetime',
            'due_date' => 'date',
            'returned_at' => 'datetime',
            'fine_amount' => 'decimal:2',
            'fine_waived' => 'boolean',
            'fine_paid' => 'boolean',
            'fine_paid_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class);
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(LibraryMember::class, 'member_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    public function reservation(): HasOne
    {
        return $this->hasOne(BookReservation::class, 'fulfilled_loan_id');
    }

    public function isOverdue(): bool
    {
        return $this->status->isActive() && $this->due_date->isPast();
    }

    public function daysOverdue(): int
    {
        if (! $this->isOverdue()) {
            return 0;
        }

        return (int) $this->due_date->diffInDays(now());
    }
}
