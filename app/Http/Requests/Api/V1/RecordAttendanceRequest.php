<?php

namespace App\Http\Requests\Api\V1;

use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Record a class register. Pupils must be enrolled in the route's class in the current
 * school (the web form only checks that the id exists anywhere).
 */
class RecordAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Attendance::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var AcademicClass $academicClass */
        $academicClass = $this->route('academicClass');

        return [
            'date' => ['required', 'date', 'before_or_equal:today'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.pupil_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('academic_students', 'id')
                    ->where('school_id', tenant('id'))
                    ->where('academic_class_id', $academicClass->id)
                    ->whereNull('deleted_at'),
            ],
            'records.*.status' => ['required', 'string', Rule::in(['present', 'absent'])],
            'records.*.is_late' => ['sometimes', 'boolean'],
            'records.*.is_excused' => ['sometimes', 'boolean'],
            'records.*.remarks' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Records in the shape UpsertAttendanceRecords expects.
     *
     * @return list<array<string, mixed>>
     */
    public function attendanceRecords(): array
    {
        return array_map(function (array $record): array {
            $record['attendable_id'] = $record['pupil_id'];
            unset($record['pupil_id']);

            return $record;
        }, $this->validated('records'));
    }
}
