<?php

namespace App\Modules\School\LibraryManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\LibraryManagement\Enums\LoanStatus;
use App\Modules\School\LibraryManagement\Enums\ReservationStatus;
use App\Modules\School\LibraryManagement\Models\Library;
use Inertia\Inertia;
use Inertia\Response;

class LibraryDashboardController extends Controller
{
    public function __invoke(Library $library): Response
    {
        $stats = [
            'total_books'      => $library->books()->count(),
            'total_copies'     => $library->copies()->count(),
            'available_copies' => $library->copies()->where('status', 'available')->count(),
            'active_loans'     => $library->loans()->whereIn('status', [LoanStatus::ISSUED->value, LoanStatus::OVERDUE->value])->count(),
            'overdue_loans'    => $library->loans()->where('status', LoanStatus::OVERDUE->value)->count(),
            'total_members'        => $library->members()->count(),
            'pending_reservations' => $library->reservations()->where('status', ReservationStatus::PENDING->value)->count(),
            'fines_unpaid'     => (float) $library->loans()
                ->where('fine_paid', false)
                ->where('fine_waived', false)
                ->where('fine_amount', '>', 0)
                ->sum('fine_amount'),
        ];

        return Inertia::render('school/modules/library-management/Dashboard', [
            'library' => $library,
            'stats'   => $stats,
        ]);
    }
}
