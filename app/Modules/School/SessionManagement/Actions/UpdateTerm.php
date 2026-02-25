<?php

namespace App\Modules\School\SessionManagement\Actions;

use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Support\Facades\DB;

class UpdateTerm
{
    public function handle(Term $term, array $data): Term
    {
        return DB::transaction(function () use ($term, $data) {
            if (! empty($data['is_current'])) {
                Term::query()->where('id', '!=', $term->id)->update(['is_current' => false]);
            }

            $term->update($data);

            return $term->fresh();
        });
    }
}
