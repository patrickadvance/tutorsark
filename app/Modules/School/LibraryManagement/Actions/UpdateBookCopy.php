<?php

namespace App\Modules\School\LibraryManagement\Actions;

use App\Modules\School\LibraryManagement\Models\BookCopy;

class UpdateBookCopy
{
    public function handle(BookCopy $copy, array $data): BookCopy
    {
        $copy->update($data);

        return $copy->fresh();
    }
}
