<?php

namespace Database\Seeders;

use App\Modules\School\FeesManagement\Models\FeeStructure;
use App\Modules\School\FeesManagement\Models\StudentFee;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Database\Seeder;

class StudentFeeSeeder extends Seeder
{
    /**
     * Generate a StudentFee for every active enrolled student × every
     * applicable fee structure for their class. Skips duplicates.
     */
    public function run(): void
    {
        $students = AcademicStudent::where('is_active', true)
            ->with('academicClass')
            ->get();

        foreach ($students as $student) {
            $structures = FeeStructure::where('academic_session_id', $student->academicClass->academic_session_id)
                ->where('school_class_id', $student->academicClass->school_class_id)
                ->get();

            foreach ($structures as $structure) {
                $exists = StudentFee::where('user_id', $student->user_id)
                    ->where('fee_structure_id', $structure->id)
                    ->whereNull('deleted_at')
                    ->exists();

                if ($exists) {
                    continue;
                }

                StudentFee::factory()->create([
                    'school_id'           => $student->school_id,
                    'user_id'             => $student->user_id,
                    'academic_student_id' => $student->id,
                    'fee_structure_id'    => $structure->id,
                    'amount'              => $structure->amount,
                ]);
            }
        }
    }
}
