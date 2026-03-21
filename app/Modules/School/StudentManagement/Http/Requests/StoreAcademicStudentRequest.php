<?php

namespace App\Modules\School\StudentManagement\Http\Requests;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAcademicStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'academic_class_id' => ['required', 'exists:academic_classes,id'],
            'user_id' => [
                'required',
                'exists:users,id',
                // Must have a student profile in this school
                Rule::exists('student_profiles', 'user_id')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at'),
                // Must not already be enrolled in this class
                Rule::unique('academic_students')
                    ->where('academic_class_id', $this->input('academic_class_id'))
                    ->whereNull('deleted_at'),
                // Must not already be enrolled in any class within the same session
                function (string $attribute, mixed $value, Closure $fail): void {
                    $sessionId = AcademicClass::where('id', $this->input('academic_class_id'))
                        ->value('academic_session_id');

                    if (!$sessionId) {
                        return;
                    }

                    $alreadyEnrolled = AcademicStudent::whereNull('deleted_at')
                        ->where('user_id', $value)
                        ->whereHas('academicClass', fn ($q) => $q->where('academic_session_id', $sessionId))
                        ->exists();

                    if ($alreadyEnrolled) {
                        $fail('This student is already enrolled in a class for this session.');
                    }
                },
            ],
            'enrolled_at' => ['nullable', 'date'],
            'notes'       => ['nullable', 'string', 'max:2000'],
        ];
    }
}
