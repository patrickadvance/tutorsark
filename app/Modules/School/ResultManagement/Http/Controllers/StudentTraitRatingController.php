<?php

namespace App\Modules\School\ResultManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Models\StudentResult;
use App\Modules\School\ResultManagement\Models\StudentTrait;
use App\Modules\School\ResultManagement\Models\StudentTraitRating;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentTraitRatingController extends Controller
{
    use AuthorizesRequests;

    /**
     * Bulk-upsert trait ratings for all students in a class × term.
     *
     * Request body:
     * {
     *   "ratings": {
     *     "<student_uuid>": {
     *       "<trait_uuid>": 1-5 | null
     *     }
     *   }
     * }
     */
    public function sync(Request $request, AcademicClass $academic_class, Term $term): RedirectResponse
    {
        abort_if(
            (int) Auth::id() !== (int) $academic_class->teacher_id,
            403,
            'Only the class teacher can enter trait ratings.'
        );

        $data = $request->validate([
            'ratings'           => ['required', 'array'],
            'ratings.*'         => ['array'],
            'ratings.*.*'       => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        // Pre-load all active traits for this school
        $traitsByUuid = StudentTrait::where('is_active', true)
            ->get()
            ->keyBy('uuid');

        foreach ($data['ratings'] as $studentUuid => $traitRatings) {
            $student = AcademicStudent::where('uuid', $studentUuid)
                ->where('academic_class_id', $academic_class->id)
                ->first();

            if (! $student) {
                continue;
            }

            // Block writes if the student's result is already published
            $isPublished = StudentResult::where('academic_student_id', $student->id)
                ->where('term_id', $term->id)
                ->where('is_published', true)
                ->exists();

            if ($isPublished) {
                abort(403, 'Cannot modify trait ratings for a published result.');
            }

            foreach ($traitRatings as $traitUuid => $rating) {
                $trait = $traitsByUuid->get($traitUuid);
                if (! $trait) {
                    continue;
                }

                if ($rating === null) {
                    // Remove rating if null
                    StudentTraitRating::where('academic_student_id', $student->id)
                        ->where('term_id', $term->id)
                        ->where('student_trait_id', $trait->id)
                        ->delete();
                } else {
                    StudentTraitRating::updateOrCreate(
                        [
                            'academic_student_id' => $student->id,
                            'term_id'             => $term->id,
                            'student_trait_id'    => $trait->id,
                        ],
                        ['rating' => $rating]
                    );
                }
            }
        }

        return back()->with('success', 'Trait ratings saved successfully.');
    }
}
