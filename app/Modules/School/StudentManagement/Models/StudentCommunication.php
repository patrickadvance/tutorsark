<?php

namespace App\Modules\School\StudentManagement\Models;

use App\Concerns\Auditable;
use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\StudentManagement\Policies\StudentCommunicationPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(StudentCommunicationPolicy::class)]
class StudentCommunication extends Model
{
    use Auditable, BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    protected $table = 'student_communications';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'acknowledged_at' => 'datetime',
            'requires_acknowledgment' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ── Relationships ───

    public function academicStudent(): BelongsTo
    {
        return $this->belongsTo(AcademicStudent::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    // ── Helpers ───

    public function isAcknowledged(): bool
    {
        return $this->acknowledged_at !== null;
    }

    public static function typeOptions(): array
    {
        return [
            ['value' => 'note',        'label' => 'Note'],
            ['value' => 'achievement', 'label' => 'Achievement'],
            ['value' => 'concern',     'label' => 'Concern'],
            ['value' => 'incident',    'label' => 'Incident'],
            ['value' => 'reminder',    'label' => 'Reminder'],
        ];
    }
}
