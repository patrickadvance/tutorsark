<?php

namespace App\Modules\School\SessionManagement\Actions;

use App\Modules\School\SessionManagement\Models\Term;

class UpdateTerm
{
    public function handle(Term $term, array $data): Term
    {
        $term->update($data);

        return $term->fresh();
    }
}
