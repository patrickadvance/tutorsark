<?php

namespace App\Modules\School\LibraryManagement\Actions;

use App\Modules\School\LibraryManagement\Models\Book;
use App\Modules\School\LibraryManagement\Models\Library;

class CreateBook
{
    public function handle(Library $library, array $data): Book
    {
        return $library->books()->create($data);
    }
}
