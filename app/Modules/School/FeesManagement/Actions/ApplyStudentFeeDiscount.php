<?php

namespace App\Modules\School\FeesManagement\Actions;

use App\Models\User;
use App\Modules\School\FeesManagement\Models\StudentFee;
use Illuminate\Support\Carbon;

class ApplyStudentFeeDiscount
{
    public function handle(StudentFee $studentFee, array $data, User $appliedBy): StudentFee
    {
        $studentFee->update([
            'discount_amount' => $data['discount_amount'],
            'discount_reason' => $data['discount_reason'] ?? null,
            'discount_by'     => $appliedBy->id,
            'discount_at'     => Carbon::now(),
        ]);

        return $studentFee->fresh();
    }
}
