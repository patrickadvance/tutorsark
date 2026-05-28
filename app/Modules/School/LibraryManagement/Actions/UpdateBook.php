<?php

namespace App\Modules\School\LibraryManagement\Actions;

use App\Modules\School\LibraryManagement\Models\Book;

class UpdateBook
{
    public function handle(Book $book, array $data): Book
    {
        $book->update($data);

        return $book->fresh();
    }
}
