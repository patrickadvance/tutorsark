<?php

namespace App\Modules\School\FeesManagement\Actions;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\FeesManagement\Models\FeeStructure;
use App\Modules\School\PaymentManagement\Enums\InvoiceItemCategory;
use App\Modules\School\PaymentManagement\Enums\InvoiceType;
use App\Modules\School\PaymentManagement\Models\Invoice;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\AcademicStudent;

class GenerateSchoolFeeInvoice
{
    /**
     * Generate Invoice + InvoiceItem records for enrolled students in the given
     * academic class, based on all applicable non-optional fee structures.
     *
     * - When $termId is supplied, only structures for that term are processed.
     * - Already-existing invoice items (not soft-deleted) for the same
     *   student + fee_structure pair are skipped — safe to call multiple times.
     *
     * @return int Number of newly created invoice items.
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

        $structures = $query->with('feeType')->get();

        if ($structures->isEmpty()) {
            return 0;
        }

        // Pre-load term due-dates.
        $termEndDates = Term::whereIn('id', $structures->pluck('term_id')->unique())
            ->pluck('end_date', 'id');

        $students = AcademicStudent::where('academic_class_id', $academicClass->id)
            ->where('is_active', true)
            ->get(['id', 'user_id']);

        $count = 0;

        foreach ($students as $enrolledStudent) {
            // Group structures by term so we can ensure one invoice per term
            $byTerm = $structures->groupBy('term_id');

            foreach ($byTerm as $tId => $termStructures) {
                $dueDate = $termEndDates[$tId] ?? null;

                // Get the term's academic_session_id from the first structure
                $sessionId = $termStructures->first()?->academic_session_id;

                // Ensure an invoice exists for this student + term
                $invoice = Invoice::firstOrCreate(
                    [
                        'school_id' => $academicClass->school_id,
                        'user_id'   => $enrolledStudent->user_id,
                        'term_id'   => $tId,
                        'type'      => InvoiceType::SCHOOL_FEE->value,
                    ],
                    [
                        'academic_session_id' => $sessionId,
                        'due_date'            => $dueDate,
                        'status'              => 'pending',
                    ]
                );

                foreach ($termStructures as $structure) {
                    // Skip if an item already exists for this student + fee structure.
                    $exists = \App\Modules\School\PaymentManagement\Models\InvoiceItem::where('invoice_id', $invoice->id)
                        ->where('itemable_type', 'fee_structure')
                        ->where('itemable_id', $structure->id)
                        ->whereNull('deleted_at')
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    $invoice->invoiceItems()->create([
                        'school_id'       => $academicClass->school_id,
                        'itemable_type'   => 'fee_structure',
                        'itemable_id'     => $structure->id,
                        'title'           => $structure->feeType?->name ?? 'Fee',
                        'category'        => InvoiceItemCategory::TUITION->value,
                        'quantity'        => 1,
                        'unit_amount'     => $structure->amount,
                        'total_amount'    => $structure->amount,
                        'discount_amount' => 0,
                    ]);

                    $count++;
                }
            }
        }

        return $count;
    }
}
