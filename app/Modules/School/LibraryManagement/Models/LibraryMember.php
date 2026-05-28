<?php

namespace App\Modules\School\LibraryManagement\Models;

use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\LibraryManagement\Enums\LibraryMemberStatus;
use App\Modules\School\LibraryManagement\Enums\LibraryMemberType;
use App\Modules\School\LibraryManagement\Models\BookLoan;
use App\Modules\School\LibraryManagement\Models\BookReservation;
use App\Modules\School\LibraryManagement\Policies\LibraryMemberPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(LibraryMemberPolicy::class)]
class LibraryMember extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'member_type'             => LibraryMemberType::class,
            'status'                  => LibraryMemberStatus::class,
            'membership_expiry_date'  => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(BookLoan::class, 'member_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(BookReservation::class, 'member_id');
    }

    public function activeLoans(): HasMany
    {
        return $this->loans()->whereIn('status', ['issued', 'overdue']);
    }
}
