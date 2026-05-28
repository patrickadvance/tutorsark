<?php

namespace App\Modules\School\LibraryManagement\Actions;

use App\Modules\School\LibraryManagement\Models\Library;

class CreateLibrary
{
    public function handle(array $data): Library
    {
        return Library::create($data);
    }
}
