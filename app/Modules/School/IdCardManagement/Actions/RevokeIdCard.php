<?php

namespace App\Modules\School\IdCardManagement\Actions;

use App\Modules\School\IdCardManagement\Enums\IdCardStatus;
use App\Modules\School\IdCardManagement\Models\IdCard;

class RevokeIdCard
{
    public function handle(IdCard $idCard, IdCardStatus $status = IdCardStatus::INACTIVE, ?string $reason = null): IdCard
    {
        $idCard->changeStatus($status, reason: $reason);

        return $idCard->refresh();
    }
}
