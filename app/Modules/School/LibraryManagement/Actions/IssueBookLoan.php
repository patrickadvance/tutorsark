<?php

namespace App\Modules\School\LibraryManagement\Actions;

use App\Modules\School\LibraryManagement\Enums\BookCopyStatus;
use App\Modules\School\LibraryManagement\Enums\LoanStatus;
use App\Modules\School\LibraryManagement\Enums\ReservationStatus;
use App\Modules\School\LibraryManagement\Models\BookCopy;
use App\Modules\School\LibraryManagement\Models\BookLoan;
use App\Modules\School\LibraryManagement\Models\Library;
use App\Modules\School\LibraryManagement\Models\LibraryMember;
use Illuminate\Validation\ValidationException;

class IssueBookLoan
{
    public function handle(Library $library, BookCopy $copy, LibraryMember $member, array $data): BookLoan
    {
        $wasReserved = $copy->status === BookCopyStatus::RESERVED;

        $this->validate($library, $copy, $member);

        $loan = $library->loans()->create([
            'book_copy_id' => $copy->id,
            'member_id'    => $member->id,
            'issued_by'    => $data['issued_by'],
            'issued_at'    => now(),
            'due_date'     => $data['due_date'],
            'notes'        => $data['notes'] ?? null,
            'status'       => LoanStatus::ISSUED,
        ]);

        if ($wasReserved) {
            $this->fulfillReservation($copy, $member, $loan);
        }

        return $loan;
    }

    private function fulfillReservation(BookCopy $copy, LibraryMember $member, BookLoan $loan): void
    {
        // Prefer member's own READY_FOR_PICKUP reservation, then PENDING, then oldest of either
        $activeStatuses = [ReservationStatus::READY_FOR_PICKUP->value, ReservationStatus::PENDING->value];

        $reservation = $copy->book
            ->reservations()
            ->whereIn('status', $activeStatuses)
            ->where('member_id', $member->id)
            ->first()
            ?? $copy->book
                ->reservations()
                ->whereIn('status', $activeStatuses)
                ->oldest()
                ->first();

        if ($reservation) {
            $reservation->update([
                'status'            => ReservationStatus::FULFILLED,
                'fulfilled_loan_id' => $loan->id,
            ]);
        }
    }

    private function validate(Library $library, BookCopy $copy, LibraryMember $member): void
    {
        if (! in_array($copy->status, [BookCopyStatus::AVAILABLE, BookCopyStatus::RESERVED])) {
            throw ValidationException::withMessages([
                'book_copy_id' => 'This copy is not available for loan.',
            ]);
        }

        if (! $member->status->canBorrow()) {
            throw ValidationException::withMessages([
                'member_id' => 'This member\'s account is not active.',
            ]);
        }

        $maxBooks = $member->member_type->value === 'staff'
            ? $library->max_books_staff
            : $library->max_books_student;

        $activeLoansCount = $member->activeLoans()->count();

        if ($activeLoansCount >= $maxBooks) {
            throw ValidationException::withMessages([
                'member_id' => "This member has reached the maximum loan limit of {$maxBooks} books.",
            ]);
        }
    }
}
