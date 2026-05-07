<?php

namespace App\Modules\School\SessionManagement\Actions;

use App\Events\TermCreated;
use App\Modules\School\SessionManagement\Models\Term;

class CreateTerm
{
    public function handle(array $data): Term
    {
        $term = Term::create($data);

        TermCreated::dispatch($term, $term->school_id);

        return $term;
    }
}
