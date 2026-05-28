<?php

namespace App\Modules\School\LibraryManagement\Actions;

use App\Modules\School\LibraryManagement\Enums\BookCopyStatus;
use App\Modules\School\LibraryManagement\Enums\LoanStatus;
use App\Modules\School\LibraryManagement\Enums\ReservationStatus;
use App\Modules\School\LibraryManagement\Models\Book;
use App\Modules\School\LibraryManagement\Models\BookReservation;
use App\Modules\School\LibraryManagement\Models\LibraryMember;
use Illuminate\Validation\ValidationException;

class CreateBookReservation
{
    public function handle(Book $book, LibraryMember $member, array $data): BookReservation
    {
        $this->validate($book, $member);

        $queuePosition = BookReservation::where('book_id', $book->id)
            ->whereIn('status', [ReservationStatus::PENDING->value, ReservationStatus::READY_FOR_PICKUP->value])
            ->count() + 1;

        return $book->reservations()->create([
            'library_id'  => $book->library_id,
            'member_id'   => $member->id,
            'reserved_at' => now(),
            'expires_at'  => $data['expires_at'] ?? null,
            'status'      => ReservationStatus::PENDING,
        ]);
    }

    private function validate(Book $book, LibraryMember $member): void
    {
        if (! $member->status->canBorrow()) {
            throw ValidationException::withMessages([
                'member_id' => 'This member\'s account is not active.',
            ]);
        }

        // Only allow reservation when no copies are on shelf
        $availableCopies = $book->copies()
            ->where('status', BookCopyStatus::AVAILABLE->value)
            ->count();

        if ($availableCopies > 0) {
            throw ValidationException::withMessages([
                'book_id' => "There are {$availableCopies} available cop" . ($availableCopies === 1 ? 'y' : 'ies') . ' on shelf — please issue a loan instead.',
            ]);
        }

        // Block if member already has this book borrowed
        $alreadyBorrowed = $member->loans()
            ->whereHas('copy', fn ($q) => $q->where('book_id', $book->id))
            ->whereIn('status', [LoanStatus::ISSUED->value, LoanStatus::OVERDUE->value])
            ->exists();

        if ($alreadyBorrowed) {
            throw ValidationException::withMessages([
                'book_id' => 'This member already has a copy of this book on loan.',
            ]);
        }

        // Block duplicate pending/ready reservations
        $alreadyReserved = $book->reservations()
            ->where('member_id', $member->id)
            ->whereIn('status', [ReservationStatus::PENDING->value, ReservationStatus::READY_FOR_PICKUP->value])
            ->exists();

        if ($alreadyReserved) {
            throw ValidationException::withMessages([
                'book_id' => 'This member already has an active reservation for this book.',
            ]);
        }
    }
}
