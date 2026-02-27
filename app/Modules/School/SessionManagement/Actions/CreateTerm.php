<?php

namespace App\Modules\School\SessionManagement\Actions;

use App\Modules\School\SessionManagement\Models\Term;

class CreateTerm
{
    public function handle(array $data): Term
    {
        return Term::create($data);
    }
}
