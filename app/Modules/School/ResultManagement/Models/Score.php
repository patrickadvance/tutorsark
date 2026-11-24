<?php

namespace App\Modules\School\ResultManagement\Models;

use App\Concerns\Auditable;
use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\ResultManagement\Policies\ScorePolicy;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\SubjectManagement\Models\Subject;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(ScorePolicy::class)]
class Score extends Model
{
    use Auditable, BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'score' => 'decimal:2',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function academicStudent(): BelongsTo
    {
        return $this->belongsTo(AcademicStudent::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function scoreType(): BelongsTo
    {
        return $this->belongsTo(ScoreType::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
