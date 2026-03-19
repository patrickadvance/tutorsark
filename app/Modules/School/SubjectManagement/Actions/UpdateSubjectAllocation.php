<?php

namespace App\Modules\School\SubjectManagement\Actions;

use App\Modules\School\SubjectManagement\Models\SubjectAllocation;

class UpdateSubjectAllocation
{
    public function handle(SubjectAllocation $allocation, array $data): SubjectAllocation
    {
        $allocation->update($data);

        return $allocation->fresh();
    }
}
