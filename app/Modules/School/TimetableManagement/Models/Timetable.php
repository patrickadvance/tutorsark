<?php

namespace App\Modules\School\TimetableManagement\Models;

use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\TimetableManagement\Policies\TimetablePolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(TimetablePolicy::class)]
class Timetable extends Model
{
    use BelongsToTenant, HasUuids, SoftDeletes;

    protected $table = 'timetables';

    protected $guarded = [];

    protected $casts = [
        'published_at' => 'datetime:Y-m-d H:i:s',
        'created_at'   => 'datetime:Y-m-d H:i:s',
        'updated_at'   => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class, 'academic_class_id');
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class, 'term_id');
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class, 'timetable_id');
    }
}
