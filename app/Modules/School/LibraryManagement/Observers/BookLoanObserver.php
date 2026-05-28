<?php

namespace App\Modules\School\LibraryManagement\Observers;

use App\Modules\School\LibraryManagement\Enums\BookCopyStatus;
use App\Modules\School\LibraryManagement\Enums\LoanStatus;
use App\Modules\School\LibraryManagement\Enums\ReservationStatus;
use App\Modules\School\LibraryManagement\Models\BookLoan;

class BookLoanObserver
{
    public function created(BookLoan $loan): void
    {
        $loan->copy()->update(['status' => BookCopyStatus::BORROWED]);
    }

    public function updated(BookLoan $loan): void
    {
        if (! $loan->wasChanged('status')) {
            return;
        }

        if ($loan->status === LoanStatus::RETURNED) {
            $this->freeCopyAndActivateNextReservation($loan);
        } elseif ($loan->status === LoanStatus::LOST) {
            $loan->copy()->update(['status' => BookCopyStatus::LOST]);
        }
    }

    private function freeCopyAndActivateNextReservation(BookLoan $loan): void
    {
        $nextReservation = $loan->copy->book
            ->reservations()
            ->where('status', ReservationStatus::PENDING)
            ->oldest()
            ->first();

        if ($nextReservation) {
            // Mark the copy as reserved for pickup
            $loan->copy()->update(['status' => BookCopyStatus::RESERVED]);

            // Give the first-in-queue member a configurable pickup window
            $pickupDays = $loan->copy->book->library->pickup_window_days ?? 2;

            $nextReservation->update([
                'status'     => ReservationStatus::READY_FOR_PICKUP,
                'expires_at' => now()->addDays($pickupDays),
            ]);
        } else {
            $loan->copy()->update(['status' => BookCopyStatus::AVAILABLE]);
        }
    }
}
