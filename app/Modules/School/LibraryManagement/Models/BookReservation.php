<?php

namespace App\Modules\School\LibraryManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\LibraryManagement\Enums\ReservationStatus;
use App\Modules\School\LibraryManagement\Policies\BookReservationPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(BookReservationPolicy::class)]
class BookReservation extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => ReservationStatus::class,
            'reserved_at' => 'datetime',
            'expires_at' => 'datetime',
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

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(LibraryMember::class, 'member_id');
    }

    public function fulfilledLoan(): BelongsTo
    {
        return $this->belongsTo(BookLoan::class, 'fulfilled_loan_id');
    }
}
