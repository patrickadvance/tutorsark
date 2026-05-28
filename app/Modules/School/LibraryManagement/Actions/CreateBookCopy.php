<?php

namespace App\Modules\School\LibraryManagement\Actions;

use App\Modules\School\LibraryManagement\Models\Book;
use App\Modules\School\LibraryManagement\Models\BookCopy;

class CreateBookCopy
{
    public function handle(Book $book, array $data): BookCopy
    {
        $data['library_id'] = $book->library_id;

        return $book->copies()->create($data);
    }
}
