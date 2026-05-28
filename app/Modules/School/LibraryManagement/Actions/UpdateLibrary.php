<?php

namespace App\Modules\School\LibraryManagement\Actions;

use App\Modules\School\LibraryManagement\Models\Library;

class UpdateLibrary
{
    public function handle(Library $library, array $data): Library
    {
        $library->update($data);

        return $library->fresh();
    }
}
