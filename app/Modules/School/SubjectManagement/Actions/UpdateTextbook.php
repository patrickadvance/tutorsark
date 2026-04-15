<?php

namespace App\Modules\School\SubjectManagement\Actions;

use App\Modules\School\SubjectManagement\Models\Textbook;

class UpdateTextbook
{
    public function handle(Textbook $textbook, array $data): Textbook
    {
        $textbook->update($data);

        return $textbook->fresh();
    }
}
