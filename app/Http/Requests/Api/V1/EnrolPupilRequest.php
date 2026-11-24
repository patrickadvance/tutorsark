<?php

namespace App\Http\Requests\Api\V1;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\StudentManagement\Http\Requests\StoreAcademicStudentRequest;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use Illuminate\Validation\Rule;

/**
 * API enrolment: same rules as the web form, addressed by UUID, with the class lookup
 * scoped to the current school.
 */
class EnrolPupilRequest extends StoreAcademicStudentRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', AcademicStudent::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'academic_class_id' => AcademicClass::query()->where('uuid', $this->input('class'))->value('id'),
            'user_id' => StudentProfile::query()->where('uuid', $this->input('student_profile'))->value('user_id'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        $rules['class'] = ['required', 'uuid'];
        $rules['student_profile'] = ['required', 'uuid'];
        $rules['academic_class_id'] = [
            'required',
            Rule::exists('academic_classes', 'id')->where('school_id', tenant('id')),
        ];

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    public function enrolmentData(): array
    {
        return collect($this->validated())->only(['academic_class_id', 'user_id', 'enrolled_at', 'notes'])->all();
    }
}
