<?php

namespace App\Modules\School\FeesManagement\Models;

use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\FeesManagement\Policies\StudentFeePolicy;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Database\Factories\StudentFeeFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(StudentFeePolicy::class)]
class StudentFee extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

    protected $table = 'student_fees';
    protected $guarded = [];

    protected static function newFactory(): Factory
    {
        return StudentFeeFactory::new();
    }

    protected function casts(): array
    {
        return [
            'amount'          => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'discount_at'     => 'datetime',
            'is_waived'       => 'boolean',
            'waived_at'       => 'datetime',
        ];
    }

    public function getRouteKeyName(): string { return 'uuid'; }

    /**
     * The effective amount owed after discount: amount - discount_amount.
     */
    protected function finalAmount(): Attribute
    {
        return Attribute::get(fn () => bcsub($this->amount, $this->discount_amount, 2));
    }

    // ── Relations ────────────────────────────────────────────────────────────

    /** The student (debt owner — follows across class changes). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The fee structure this charge was generated from. */
    public function feeStructure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class);
    }

    /** The enrollment that triggered the charge (nullable). */
    public function academicStudent(): BelongsTo
    {
        return $this->belongsTo(AcademicStudent::class);
    }

    /** Who applied the discount. */
    public function discountBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'discount_by');
    }

    /** Who waived the fee. */
    public function waivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    /** The invoice this fee line item belongs to. */
    public function feeInvoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class);
    }
}
