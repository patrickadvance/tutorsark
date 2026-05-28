<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\LibraryManagement\Models\Book;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SubjectAllocationBookController extends Controller
{
    use AuthorizesRequests;

    public function store(
        Request           $request,
        AcademicClass     $academic_class,
        SubjectAllocation $subject,
    ): RedirectResponse {
        $this->authorize('update', $subject);

        $request->validate([
            'book_uuid' => ['required', 'string', 'exists:books,uuid'],
        ]);

        $book = Book::where('uuid', $request->book_uuid)->firstOrFail();

        $subject->books()->syncWithoutDetaching([$book->id]);

        return back()->with('success', 'Book attached to subject successfully.');
    }

    public function destroy(
        AcademicClass     $academic_class,
        SubjectAllocation $subject,
        Book              $book,
    ): RedirectResponse {
        $this->authorize('update', $subject);

        $subject->books()->detach($book->id);

        return back()->with('success', 'Book removed from this subject.');
    }
}
