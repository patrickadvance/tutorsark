<?php

namespace App\Modules\School\LibraryManagement\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Modules\School\LibraryManagement\Enums\BookCondition;
use App\Modules\School\LibraryManagement\Enums\BookCopyStatus;
use App\Modules\School\LibraryManagement\Policies\BookCopyPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(BookCopyPolicy::class)]
class BookCopy extends Model
{
    use BelongsToTenant, HasFactory, HasStatusTracking, HasUuids, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'condition' => BookCondition::class,
            'status' => BookCopyStatus::class,
            'acquisition_date' => 'date',
            'cost' => 'decimal:2',
            'status_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(BookLoan::class);
    }

    public function activeloan(): HasMany
    {
        return $this->loans()->whereIn('status', ['issued', 'overdue']);
    }
}
