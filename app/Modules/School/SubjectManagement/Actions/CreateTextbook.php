<?php

namespace App\Modules\School\SubjectManagement\Actions;

use App\Modules\School\SubjectManagement\Models\Textbook;

class CreateTextbook
{
    public function handle(array $data): Textbook
    {
        return Textbook::create($data);
    }
}
