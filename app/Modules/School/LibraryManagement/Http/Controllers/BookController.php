<?php

namespace App\Modules\School\LibraryManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\LibraryManagement\Actions\CreateBook;
use App\Modules\School\LibraryManagement\Actions\UpdateBook;
use App\Modules\School\LibraryManagement\Enums\BookCategory;
use App\Modules\School\LibraryManagement\Enums\BookCondition;
use App\Modules\School\LibraryManagement\Enums\BookCopyStatus;
use App\Modules\School\LibraryManagement\Enums\BookGenre;
use App\Modules\School\LibraryManagement\Enums\BookLanguage;
use App\Modules\School\LibraryManagement\Enums\ReservationStatus;
use App\Modules\School\LibraryManagement\Http\Requests\StoreBookRequest;
use App\Modules\School\LibraryManagement\Http\Requests\UpdateBookRequest;
use App\Modules\School\LibraryManagement\Models\Book;
use App\Modules\School\LibraryManagement\Models\Library;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, Library $library): Response
    {
        $this->authorize('viewAny', Book::class);

        $query = $library->books();

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', (string) $request->string('category'));
        }

        $books = $query->withCount([
            'copies as total_copies',
            'copies as available_copies' => fn ($q) => $q->where('status', 'available'),
        ])->latest('id')->paginate(20)->withQueryString();

        return Inertia::render('school/modules/library-management/books/Index', [
            'library'    => $library,
            'books'      => $books,
            'filters'    => $request->only(['search', 'category']),
            'languages'  => BookLanguage::options(),
            'categories' => BookCategory::options(),
            'genres'     => BookGenre::options(),
        ]);
    }

    public function store(StoreBookRequest $request, Library $library, CreateBook $action): RedirectResponse
    {
        $this->authorize('create', Book::class);

        $action->handle($library, $request->validated());

        return redirect()->back()->with('success', 'Book added to catalog successfully.');
    }

    public function show(Book $book): Response
    {
        $this->authorize('view', $book);

        $book->load([
            'library',
            'copies'       => fn ($q) => $q->orderBy('barcode'),
            'reservations' => fn ($q) => $q->with('member.user')->orderBy('reserved_at', 'desc'),
        ]);
        $book->loadCount([
            'copies as total_copies',
            'copies as available_copies' => fn ($q) => $q->where('status', 'available'),
        ]);

        return Inertia::render('school/modules/library-management/books/Show', [
            'library'             => $book->library,
            'book'                => $book,
            'reservations'        => $book->reservations,
            'languages'           => BookLanguage::options(),
            'categories'          => BookCategory::options(),
            'genres'              => BookGenre::options(),
            'conditions'          => BookCondition::options(),
            'statuses'            => BookCopyStatus::options(),
            'reservationStatuses' => ReservationStatus::options(),
        ]);
    }

    public function update(UpdateBookRequest $request, Library $library, Book $book, UpdateBook $action): RedirectResponse
    {
        $this->authorize('update', $book);

        $action->handle($book, $request->validated());

        return redirect()->back()->with('success', 'Book updated successfully.');
    }

    public function destroy(Library $library, Book $book): RedirectResponse
    {
        $this->authorize('delete', $book);

        if ($book->copies()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete a book that has copies. Remove all copies first.');
        }

        $book->delete();

        return redirect()
            ->route('school.library-management.libraries.books.index', $library)
            ->with('success', 'Book removed from catalog.');
    }

    public function updateGenres(Request $request, Book $book): RedirectResponse
    {
        $this->authorize('update', $book);

        $validated = $request->validate([
            'genres'   => ['nullable', 'array'],
            'genres.*' => ['string', \Illuminate\Validation\Rule::in(BookGenre::values())],
        ]);

        $book->update(['genre' => $validated['genres'] ?? []]);

        return redirect()->back()->with('success', 'Genres updated.');
    }

    public function catalog(Request $request): Response
    {
        $this->authorize('viewAny', Book::class);

        $query = Book::query()
            ->with('library');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', (string) $request->string('category'));
        }

        if ($request->filled('library') && $request->library !== 'all') {
            $query->where('library_id', (int) $request->integer('library'));
        }

        $books = $query->withCount([
            'copies as total_copies',
            'copies as available_copies' => fn ($q) => $q->where('status', 'available'),
        ])->latest('id')->paginate(25)->withQueryString();

        $libraries = Library::orderBy('name')
            ->get(['id', 'uuid', 'name']);

        return Inertia::render('school/modules/library-management/books/Catalog', [
            'books'      => $books,
            'filters'    => $request->only(['search', 'category', 'library']),
            'languages'  => BookLanguage::options(),
            'categories' => BookCategory::options(),
            'libraries'  => $libraries,
        ]);
    }
}
