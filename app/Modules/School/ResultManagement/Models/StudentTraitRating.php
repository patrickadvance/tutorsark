<?php

namespace App\Modules\School\ResultManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class StudentTraitRating extends Model
{
    use SoftDeletes, BelongsToTenant, HasUuids;

    protected $table = 'student_trait_ratings';

    protected $guarded = [];

    protected $casts = [
        'rating'     => 'integer',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function studentTrait(): BelongsTo
    {
        return $this->belongsTo(StudentTrait::class);
    }

    public function academicStudent(): BelongsTo
    {
        return $this->belongsTo(AcademicStudent::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }
}
