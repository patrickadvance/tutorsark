<?php

namespace App\Modules\School\SessionManagement\Actions;

use App\Modules\School\SessionManagement\Models\AcademicSession;
use Illuminate\Support\Facades\DB;

class CreateAcademicSession
{
    public function handle(array $data): AcademicSession
    {
        return DB::transaction(function () use ($data) {
            if (! empty($data['is_current'])) {
                AcademicSession::query()->update(['is_current' => false]);
            }

            return AcademicSession::create($data);
        });
    }
}
