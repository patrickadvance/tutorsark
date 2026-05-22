<?php

namespace App\Modules\School\IdCardManagement\Actions;

use App\Modules\School\IdCardManagement\Enums\IdCardStatus;
use App\Modules\School\IdCardManagement\Models\IdCard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class IssueIdCard
{
    public function handle(Model $identifiable, array $data): IdCard
    {
        $cardNumber = IdCard::generateCardNumber();
        $userId     = Auth::id();

        $idCard = IdCard::create([
            'identifiable_type' => $identifiable->getMorphClass(),
            'identifiable_id'   => $identifiable->getKey(),
            'card_number'       => $cardNumber,
            'rfid_uid'          => $data['rfid_uid'] ?? null,
            'issued_at'         => $data['issued_at'] ?? now()->toDateString(),
            'academic_session_id' => $data['academic_session_id'] ?? null,
            'is_active'         => true,
            'status'            => IdCardStatus::ACTIVE->value,
            'status_by'         => $userId,
            'status_at'         => now(),
        ]);

        // Seed the initial status history entry (from_status = null → issued)
        $idCard->statusChanges()->create([
            'from_status' => null,
            'to_status'   => IdCardStatus::ACTIVE->value,
            'changed_by'  => $userId,
            'reason'      => $data['reason'] ?? null,
            'changed_at'  => now(),
        ]);

        return $idCard;
    }
}
