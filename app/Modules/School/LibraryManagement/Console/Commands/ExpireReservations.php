<?php

namespace App\Modules\School\LibraryManagement\Console\Commands;

use App\Modules\School\LibraryManagement\Enums\BookCopyStatus;
use App\Modules\School\LibraryManagement\Enums\ReservationStatus;
use App\Modules\School\LibraryManagement\Models\BookReservation;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    protected $signature   = 'library:expire-reservations';
    protected $description = 'Expire overdue reservations and activate the next member in queue.';

    public function handle(): int
    {
        // 1. Expire READY_FOR_PICKUP reservations whose pickup window has passed
        /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Modules\School\LibraryManagement\Models\BookReservation> $expired */
        $expired = BookReservation::where('status', ReservationStatus::READY_FOR_PICKUP)
            ->where('expires_at', '<', now())
            ->with('book.library', 'book.copies')
            ->get();

        foreach ($expired as $reservation) {
            /** @var \App\Modules\School\LibraryManagement\Models\BookReservation $reservation */
            $reservation->update(['status' => ReservationStatus::EXPIRED]);

            // Find the reserved copy for this book
            $copy = $reservation->book->copies()
                ->where('status', BookCopyStatus::RESERVED)
                ->first();

            if (! $copy) {
                continue;
            }

            // Activate next person in queue
            $next = $reservation->book
                ->reservations()
                ->where('status', ReservationStatus::PENDING)
                ->oldest()
                ->first();

            if ($next) {
                $pickupDays = $reservation->book->library->pickup_window_days ?? 2;

                $next->update([
                    'status'     => ReservationStatus::READY_FOR_PICKUP,
                    'expires_at' => now()->addDays($pickupDays),
                ]);
                // Copy remains RESERVED for the next person
            } else {
                $copy->update(['status' => BookCopyStatus::AVAILABLE]);
            }
        }

        // 2. Expire PENDING reservations whose optional expires_at has passed
        BookReservation::where('status', ReservationStatus::PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => ReservationStatus::EXPIRED->value]);

        $this->info("Expired {$expired->count()} ready-for-pickup reservation(s).");

        return self::SUCCESS;
    }
}
