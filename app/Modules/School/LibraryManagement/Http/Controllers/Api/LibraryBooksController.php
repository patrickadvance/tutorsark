<?php

namespace App\Modules\School\LibraryManagement\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\School\LibraryManagement\Models\Book;
use App\Modules\School\LibraryManagement\Models\Library;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LibraryBooksController extends Controller
{
    public function __invoke(Request $request, Library $library): JsonResponse
    {
        $query = Book::where('library_id', $library->id)
            ->where('is_active', true);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('author', 'like', "%{$search}%")
                  ->orWhere('isbn', 'like', "%{$search}%");
            });
        }

        $books = $query->withCount([
            'copies as available_copies' => fn ($q) => $q->where('status', 'available'),
        ])->orderBy('title')->limit(30)->get(['id', 'title', 'author', 'isbn']);

        return response()->json($books->map(fn ($book) => [
            'id'               => $book->id,
            'title'            => $book->title,
            'author'           => $book->author,
            'isbn'             => $book->isbn,
            'available_copies' => (int) $book->available_copies,
        ]));
    }
}
