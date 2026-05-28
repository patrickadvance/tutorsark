<?php

namespace App\Modules\School\LibraryManagement\Actions;

use App\Modules\School\LibraryManagement\Enums\LoanStatus;
use App\Modules\School\LibraryManagement\Models\BookLoan;
use Illuminate\Validation\ValidationException;

class ReturnBookLoan
{
    public function handle(BookLoan $loan, array $data): BookLoan
    {
        if (! $loan->status->isActive()) {
            throw ValidationException::withMessages([
                'loan' => 'This loan has already been returned or closed.',
            ]);
        }

        $fineAmount = $this->calculateFine($loan);

        $loan->update([
            'status'       => LoanStatus::RETURNED,
            'returned_at'  => now(),
            'returned_by'  => $data['returned_by'],
            'fine_amount'  => $fineAmount,
            'notes'        => $data['notes'] ?? $loan->notes,
        ]);

        return $loan->fresh();
    }

    private function calculateFine(BookLoan $loan): float
    {
        $library        = $loan->library;
        $gracePeriod    = (int) $library->grace_period_days;
        $finePerDay     = (float) $library->fine_per_day;

        if ($finePerDay <= 0 || ! $loan->due_date->isPast()) {
            return 0.0;
        }

        $daysOverdue = (int) $loan->due_date->diffInDays(now());
        $chargeableDays = max(0, $daysOverdue - $gracePeriod);

        return round($chargeableDays * $finePerDay, 2);
    }
}
