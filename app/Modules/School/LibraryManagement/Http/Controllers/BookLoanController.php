<?php

namespace App\Modules\School\LibraryManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\LibraryManagement\Actions\IssueBookLoan;
use App\Modules\School\LibraryManagement\Actions\ReturnBookLoan;
use App\Modules\School\LibraryManagement\Enums\LoanStatus;
use App\Modules\School\LibraryManagement\Http\Requests\IssueBookLoanRequest;
use App\Modules\School\LibraryManagement\Http\Requests\ReturnBookLoanRequest;
use App\Modules\School\LibraryManagement\Models\BookCopy;
use App\Modules\School\LibraryManagement\Models\BookLoan;
use App\Modules\School\LibraryManagement\Models\Library;
use App\Modules\School\LibraryManagement\Models\LibraryMember;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class BookLoanController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, Library $library): Response
    {
        $this->authorize('viewAny', BookLoan::class);

        $query = $library->loans()
            ->with([
                'copy.book:id,title,author',
                'member.user:id,name',
                'issuedBy:id,name',
            ]);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->whereHas('copy.book', fn ($q) => $q->where('title', 'like', "%{$search}%"))
                ->orWhereHas('member.user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', (string) $request->string('status'));
        }

        $loans = $query->latest('issued_at')->paginate(20)->withQueryString();

        $stats = [
            'total_active'  => $library->loans()->whereIn('status', ['issued', 'overdue'])->count(),
            'overdue'       => $library->loans()->where('status', LoanStatus::OVERDUE->value)->count(),
            'fines_unpaid'  => (float) $library->loans()->where('fine_paid', false)->where('fine_waived', false)->where('fine_amount', '>', 0)->sum('fine_amount'),
        ];

        return Inertia::render('school/modules/library-management/loans/Index', [
            'library' => $library,
            'loans'   => $loans,
            'stats'   => $stats,
            'statuses'=> LoanStatus::options(),
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function store(IssueBookLoanRequest $request, Library $library, IssueBookLoan $action): RedirectResponse
    {
        $this->authorize('create', BookLoan::class);

        $copy   = BookCopy::findOrFail($request->validated()['book_copy_id']);
        $member = LibraryMember::findOrFail($request->validated()['member_id']);

        $data = $request->validated();
        $data['issued_by'] = Auth::id();

        $action->handle($library, $copy, $member, $data);

        return redirect()->back()->with('success', 'Book issued successfully.');
    }

    public function return(ReturnBookLoanRequest $request, Library $library, BookLoan $loan, ReturnBookLoan $action): RedirectResponse
    {
        $this->authorize('return', $loan);

        $data = $request->validated();
        $data['returned_by'] = Auth::id();

        $action->handle($loan, $data);

        return redirect()->back()->with('success', 'Book returned successfully.');
    }

    public function waiveFine(Library $library, BookLoan $loan): RedirectResponse
    {
        $this->authorize('waiveFine', $loan);

        $loan->update(['fine_waived' => true]);

        return redirect()->back()->with('success', 'Fine waived successfully.');
    }

    public function allLoans(Request $request): Response
    {
        $this->authorize('viewAny', BookLoan::class);

        $query = BookLoan::with([
            'library:id,uuid,name',
            'copy.book:id,title,author',
            'member.user:id,name',
            'issuedBy:id,name',
        ]);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->whereHas('copy.book', fn ($q) => $q->where('title', 'like', "%{$search}%"))
                    ->orWhereHas('member.user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('library') && $request->library !== 'all') {
            $query->whereHas('library', fn ($q) => $q->where('uuid', (string) $request->string('library')));
        }

        $loans = $query->latest('issued_at')->paginate(20)->withQueryString();

        $stats = [
            'total_active' => BookLoan::whereIn('status', ['issued', 'overdue'])->count(),
            'overdue'      => BookLoan::where('status', LoanStatus::OVERDUE->value)->count(),
            'fines_unpaid' => (float) BookLoan::where('fine_paid', false)->where('fine_waived', false)->where('fine_amount', '>', 0)->sum('fine_amount'),
        ];

        $libraries = Library::select('id', 'uuid', 'name')->orderBy('name')->get();

        return Inertia::render('school/modules/library-management/loans/GlobalIndex', [
            'loans'     => $loans,
            'stats'     => $stats,
            'libraries' => $libraries,
            'statuses'  => LoanStatus::options(),
            'filters'   => $request->only(['search', 'status', 'library']),
        ]);
    }
}
