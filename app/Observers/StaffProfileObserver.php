<?php

namespace App\Observers;

use App\Enums\SchoolRole;
use App\Modules\School\IdCardManagement\Actions\IssueIdCard;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use Throwable;

class StaffProfileObserver
{
    public function created(StaffProfile $staffProfile): void
    {
        $context = $staffProfile->primaryDepartment ?? tenant();
        $staffProfile->user->assignContextRole(SchoolRole::STAFF->value, $context);

        try {
            app(IssueIdCard::class)->handle($staffProfile, [
                'issued_at' => now()->toDateString(),
            ]);
        } catch (Throwable $e) {
            logger()->error('Auto ID card issuance failed for StaffProfile '.$staffProfile->uuid.': '.$e->getMessage());
        }
    }
}
