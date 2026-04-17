<?php

namespace App\Modules\School\ResultManagement\Models;

use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\ResultManagement\Concerns\HasReportCard;
use App\Modules\School\ResultManagement\Notifications\ResultPublishedNotification;
use App\Modules\School\ResultManagement\Policies\StudentResultPolicy;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\StudentManagement\Models\Guardian;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(StudentResultPolicy::class)]
class StudentResult extends Model
{
    use SoftDeletes, BelongsToTenant, HasUuids, HasReportCard;

    protected $table = 'student_results';

    protected $guarded = [];

    protected $casts = [
        'total_score'         => 'decimal:2',
        'average_score'       => 'decimal:2',
        'grade_point_average' => 'decimal:2',
        'class_position'      => 'integer',
        'class_size'          => 'integer',
        'total_subjects'      => 'integer',
        'subjects_passed'     => 'integer',
        'is_promoted'         => 'boolean',
        'is_published'        => 'boolean',
        'published_at'        => 'datetime',
        'created_at'          => 'datetime:Y-m-d H:i:s',
        'updated_at'          => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function academicStudent(): BelongsTo
    {
        return $this->belongsTo(AcademicStudent::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * Mark this result as published and notify the student and their primary guardian via email.
     */
    public function publish(string $className, string $termName, string $sessionName): void
    {
        $this->update([
            'is_published' => true,
            'published_at' => now(),
            'published_by' => Auth::id(),
        ]);

        $this->load('academicStudent.user');

        $studentUser = $this->academicStudent?->user;
        if (! $studentUser) {
            return;
        }

        $schoolName = tenant()?->name ?? '';

        $notification = new ResultPublishedNotification(
            studentResult: $this,
            studentName:   $studentUser->name,
            className:     $className,
            termName:      $termName,
            sessionName:   $sessionName,
            schoolName:    $schoolName,
        );

        // Notify the student
        $studentUser->notify($notification);

        // Notify the primary guardian
        $guardian = Guardian::where('student_id', $studentUser->id)
            ->where('is_primary', true)
            ->first();

        if ($guardian) {
            /** @var \App\Models\User|null $guardianUser */
            $guardianUser = User::find($guardian->guardian_id);
            $guardianUser?->notify($notification);
        }
    }
}
