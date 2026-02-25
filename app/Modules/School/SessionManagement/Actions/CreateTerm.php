<?php

namespace App\Modules\School\SessionManagement\Actions;

use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Support\Facades\DB;

class CreateTerm
{
    public function handle(array $data): Term
    {
        return DB::transaction(function () use ($data) {
            if (! empty($data['is_current'])) {
                Term::query()->update(['is_current' => false]);
            }

            return Term::create($data);
        });
    }
}
