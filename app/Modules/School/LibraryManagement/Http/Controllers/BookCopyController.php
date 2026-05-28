<?php

namespace App\Modules\School\LibraryManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\LibraryManagement\Actions\CreateBookCopy;
use App\Modules\School\LibraryManagement\Actions\UpdateBookCopy;
use App\Modules\School\LibraryManagement\Enums\BookCondition;
use App\Modules\School\LibraryManagement\Enums\BookCopyStatus;
use App\Modules\School\LibraryManagement\Http\Requests\StoreBookCopyRequest;
use App\Modules\School\LibraryManagement\Http\Requests\UpdateBookCopyRequest;
use App\Modules\School\LibraryManagement\Models\Book;
use App\Modules\School\LibraryManagement\Models\BookCopy;
use App\Modules\School\LibraryManagement\Models\Library;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BookCopyController extends Controller
{
    use AuthorizesRequests;

    public function index(Library $library, Book $book): Response
    {
        $this->authorize('viewAny', BookCopy::class);

        $copies = $book->copies()->latest('id')->get();

        return Inertia::render('school/modules/library-management/books/copies/Index', [
            'library'    => $library,
            'book'       => $book,
            'copies'     => $copies,
            'conditions' => BookCondition::options(),
            'statuses'   => BookCopyStatus::options(),
        ]);
    }

    public function store(StoreBookCopyRequest $request, Library $library, Book $book, CreateBookCopy $action): RedirectResponse
    {
        $this->authorize('create', BookCopy::class);

        $action->handle($book, $request->validated());

        return redirect()->back()->with('success', 'Book copy added successfully.');
    }

    public function update(UpdateBookCopyRequest $request, Library $library, Book $book, BookCopy $copy, UpdateBookCopy $action): RedirectResponse
    {
        $this->authorize('update', $copy);

        $action->handle($copy, $request->validated());

        return redirect()->back()->with('success', 'Book copy updated successfully.');
    }

    public function destroy(Library $library, Book $book, BookCopy $copy): RedirectResponse
    {
        $this->authorize('delete', $copy);

        $copy->delete();

        return redirect()->back()->with('success', 'Book copy removed.');
    }

    public function changeStatus(Request $request, Library $library, Book $book, BookCopy $copy): RedirectResponse
    {
        $this->authorize('update', $copy);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(BookCopyStatus::values())],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $copy->changeStatus($validated['status'], reason: $validated['reason'] ?? null);

        return redirect()->back()->with('success', 'Copy status updated.');
    }
}
