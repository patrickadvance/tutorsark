<?php

namespace App\Modules\School\LibraryManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\LibraryManagement\Models\Book;
use App\Modules\School\LibraryManagement\Models\BookCopy;
use App\Modules\School\LibraryManagement\Models\BookLoan;
use App\Modules\School\LibraryManagement\Models\BookReservation;
use App\Modules\School\LibraryManagement\Policies\LibraryPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(LibraryPolicy::class)]
class Library extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'fine_per_day'        => 'decimal:2',
            'grace_period_days'   => 'integer',
            'pickup_window_days'  => 'integer',
            'max_books_student'   => 'integer',
            'max_books_staff'     => 'integer',
            'is_active'           => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\School\StaffManagement\Models\StaffProfile::class, 'manager_id');
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(BookLoan::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(BookReservation::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(LibraryMember::class);
    }
}
