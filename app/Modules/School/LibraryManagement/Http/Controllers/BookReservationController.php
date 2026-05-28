<?php

namespace App\Modules\School\LibraryManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\LibraryManagement\Actions\CreateBookReservation;
use App\Modules\School\LibraryManagement\Enums\ReservationStatus;
use App\Modules\School\LibraryManagement\Http\Requests\StoreBookReservationRequest;
use App\Modules\School\LibraryManagement\Models\Book;
use App\Modules\School\LibraryManagement\Models\BookReservation;
use App\Modules\School\LibraryManagement\Models\Library;
use App\Modules\School\LibraryManagement\Models\LibraryMember;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookReservationController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, Library $library): Response
    {
        $this->authorize('viewAny', BookReservation::class);

        $query = $library->reservations()
            ->with([
                'book:id,title,author',
                'member.user:id,name',
            ]);

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', (string) $request->string('status'));
        }

        $reservations = $query->latest('reserved_at')->paginate(20)->withQueryString();

        return Inertia::render('school/modules/library-management/reservations/Index', [
            'library'      => $library,
            'reservations' => $reservations,
            'statuses'     => ReservationStatus::options(),
            'filters'      => $request->only(['status']),
        ]);
    }

    public function store(StoreBookReservationRequest $request, Library $library, CreateBookReservation $action): RedirectResponse
    {
        $this->authorize('create', BookReservation::class);

        $book   = Book::findOrFail($request->validated()['book_id']);
        $member = LibraryMember::findOrFail($request->validated()['member_id']);

        $action->handle($book, $member, $request->validated());

        return redirect()->back()->with('success', 'Reservation created successfully.');
    }

    public function cancel(Library $library, BookReservation $reservation): RedirectResponse
    {
        $this->authorize('cancel', $reservation);

        $reservation->update(['status' => ReservationStatus::CANCELLED]);

        return redirect()->back()->with('success', 'Reservation cancelled.');
    }

    public function allReservations(Request $request): Response
    {
        $this->authorize('viewAny', BookReservation::class);

        $query = BookReservation::with([
            'library:id,uuid,name',
            'book:id,title,author',
            'member.user:id,name',
            'member:id,uuid,membership_number,user_id',
        ]);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->whereHas('book', fn ($q) => $q->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%"))
                    ->orWhereHas('member.user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('library') && $request->library !== 'all') {
            $query->whereHas('library', fn ($q) => $q->where('uuid', (string) $request->string('library')));
        }

        $reservations = $query->latest('reserved_at')->paginate(20)->withQueryString();

        $libraries = Library::select('id', 'uuid', 'name')->orderBy('name')->get();

        return Inertia::render('school/modules/library-management/reservations/GlobalIndex', [
            'reservations' => $reservations,
            'libraries'    => $libraries,
            'statuses'     => ReservationStatus::options(),
            'filters'      => $request->only(['search', 'status', 'library']),
        ]);
    }
}
