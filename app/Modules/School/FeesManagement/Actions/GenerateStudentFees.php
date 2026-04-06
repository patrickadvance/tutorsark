<?php

namespace App\Modules\School\FeesManagement\Actions;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use App\Modules\School\FeesManagement\Models\FeeStructure;
use App\Modules\School\FeesManagement\Models\StudentFee;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\AcademicStudent;

class GenerateStudentFees
{
    /**
     * Generate StudentFee records for enrolled students in the given academic
     * class, based on all applicable non-optional fee structures.
     *
     * - When $termId is supplied, only structures for that term are processed.
     * - Already-existing fees (not soft-deleted) are skipped — safe to call multiple times.
     *
     * @return int Number of newly created fee records.
     */
    public function handle(
        AcademicClass $academicClass,
        ?int          $termId = null,
    ): int {
        $query = FeeStructure::applicableToAcademicClass($academicClass)
            ->where('is_optional', false);

        if ($termId !== null) {
            $query->where('term_id', $termId);
        }

        $structures = $query->get();

        if ($structures->isEmpty()) {
            return 0;
        }

        // Pre-load term end_dates so we can set due_date on invoices.
        $termEndDates = Term::whereIn('id', $structures->pluck('term_id')->unique())
            ->pluck('end_date', 'id');

        $students = AcademicStudent::where('academic_class_id', $academicClass->id)
            ->where('is_active', true)
            ->get(['id', 'user_id']);

        $count = 0;

        foreach ($students as $enrolledStudent) {
            foreach ($structures as $structure) {
                // Skip if a fee already exists for this student + structure.
                $exists = StudentFee::where('user_id', $enrolledStudent->user_id)
                    ->where('fee_structure_id', $structure->id)
                    ->whereNull('deleted_at')
                    ->exists();

                if ($exists) {
                    continue;
                }

                $dueDate = $termEndDates[$structure->term_id] ?? null;

                // Ensure the student has a FeeInvoice for this term.
                $invoice = FeeInvoice::firstOrCreate(
                    [
                        'school_id' => $academicClass->school_id,
                        'user_id'   => $enrolledStudent->user_id,
                        'term_id'   => $structure->term_id,
                    ],
                    [
                        'academic_student_id' => $enrolledStudent->id,
                        'academic_session_id' => $structure->academic_session_id,
                        'due_date'            => $dueDate,
                        'status'              => 'pending',
                    ]
                );

                StudentFee::create([
                    'school_id'           => $academicClass->school_id,
                    'user_id'             => $enrolledStudent->user_id,
                    'academic_student_id' => $enrolledStudent->id,
                    'fee_invoice_id'      => $invoice->id,
                    'fee_structure_id'    => $structure->id,
                    'amount'              => $structure->amount,
                    'discount_amount'     => 0,
                ]);

                $count++;
            }
        }

        return $count;
    }
}
