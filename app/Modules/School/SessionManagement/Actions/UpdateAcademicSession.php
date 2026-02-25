<?php

namespace App\Modules\School\SessionManagement\Actions;

use App\Modules\School\SessionManagement\Models\AcademicSession;
use Illuminate\Support\Facades\DB;

class UpdateAcademicSession
{
    public function handle(AcademicSession $session, array $data): AcademicSession
    {
        return DB::transaction(function () use ($session, $data) {
            if (! empty($data['is_current'])) {
                AcademicSession::query()->where('id', '!=', $session->id)->update(['is_current' => false]);
            }

            $session->update($data);

            return $session->fresh();
        });
    }
}
