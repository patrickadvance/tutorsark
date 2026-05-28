<?php

namespace App\Modules\School\LibraryManagement\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\School\LibraryManagement\Models\BookCopy;
use App\Modules\School\LibraryManagement\Models\Library;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailableCopiesController extends Controller
{
    public function __invoke(Request $request, Library $library): JsonResponse
    {
        $query = BookCopy::with('book:id,title,author')
            ->where('library_id', $library->id)
            ->whereIn('status', ['available', 'reserved']);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('barcode', 'like', "%{$search}%")
                  ->orWhereHas('book', fn ($b) => $b->where('title', 'like', "%{$search}%")
                      ->orWhere('author', 'like', "%{$search}%"));
            });
        }

        $copies = $query->orderBy('barcode')->limit(30)->get(['id', 'barcode', 'status', 'book_id']);

        return response()->json($copies->map(fn ($copy) => [
            'id'      => $copy->id,
            'barcode' => $copy->barcode,
            'status'  => $copy->status->value,
            'book'    => $copy->book ? [
                'title'  => $copy->book->title,
                'author' => $copy->book->author,
            ] : null,
        ]));
    }
}
