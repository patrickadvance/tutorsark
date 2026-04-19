<?php

namespace App\Jobs;

use App\Models\School;
use App\Models\User;
use App\Modules\School\StaffManagement\Actions\CreateStaffProfile;
use App\Modules\School\StaffManagement\Enums\DepartmentStatus;
use App\Modules\School\StaffManagement\Enums\EmploymentType;
use App\Modules\School\StaffManagement\Enums\StaffProfileStatus;
use App\Modules\School\StaffManagement\Models\Department;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SetupSchoolAdminDepartment implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected School $school
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (! $this->school->school_admin_id) {
            return;
        }

        $this->school->run(function () {
            $sessionTeamId = getPermissionsTeamId();
            setPermissionsTeamId($this->school->id);

            try {
                /** @var \App\Models\User|null $admin */
                $admin = User::find($this->school->school_admin_id);

                if (! $admin) {
                    return;
                }

                // Create the Administration department
                $department = Department::firstOrCreate(
                    ['name' => 'Administration'],
                    [
                        'code'        => 'ADM',
                        'description' => 'School Administration',
                        'status'      => DepartmentStatus::ACTIVE,
                        'is_active'   => true,
                    ]
                );

                // Create staff profile for the school admin if it doesn't exist yet
                $staffProfile = StaffProfile::where('user_id', $admin->id)->first();

                if (! $staffProfile) {
                    $staffProfile = app(CreateStaffProfile::class)->handle(
                        [
                            'user_id'         => $admin->id,
                            'staff_number'    => 'STF/' . now()->format('Y') . '/001',
                            'employment_type' => EmploymentType::FULL_TIME,
                            'status'          => StaffProfileStatus::ACTIVE,
                            'is_active'       => true,
                            'date_employed'   => now(),
                        ],
                        $department->id,
                    );
                }

                // Ensure primary department is set if profile already existed
                if (! $staffProfile->primary_department_id) {
                    $staffProfile->update(['primary_department_id' => $department->id]);
                }
            } finally {
                setPermissionsTeamId($sessionTeamId);
            }
        });
    }
}
