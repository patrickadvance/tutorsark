<?php

namespace App\Modules\School\TimetableManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\ClassManagement\Models\ClassRoom;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use App\Modules\School\TimetableManagement\Policies\TimetableEntryPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(TimetableEntryPolicy::class)]
class TimetableEntry extends Model
{
    use BelongsToTenant, HasUuids;

    protected $table = 'timetable_entries';

    protected $guarded = [];

    protected $casts = [
        'day_of_week' => 'integer',
        'created_at'  => 'datetime:Y-m-d H:i:s',
        'updated_at'  => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function timetable(): BelongsTo
    {
        return $this->belongsTo(Timetable::class, 'timetable_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class, 'period_id');
    }

    public function subjectAllocation(): BelongsTo
    {
        return $this->belongsTo(SubjectAllocation::class, 'subject_allocation_id');
    }

    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_room_id');
    }
}
