<?php

namespace App\Modules\School\LibraryManagement\Models;

use App\Concerns\HasRoleHolders;
use App\Concerns\HasUuids;
use App\Enums\SchoolRole;
use App\Modules\School\LibraryManagement\Policies\LibraryPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(LibraryPolicy::class)]
class Library extends Model
{
    use BelongsToTenant, HasFactory, HasRoleHolders, HasUuids, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'fine_per_day' => 'decimal:2',
            'grace_period_days' => 'integer',
            'pickup_window_days' => 'integer',
            'max_books_student' => 'integer',
            'max_books_staff' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * The current active Librarian.
     */
    public function librarian(): HasOneThrough
    {
        return $this->contextRoleHolder(SchoolRole::LIBRARIAN);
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
