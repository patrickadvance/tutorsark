<?php

namespace App\Modules\School\AdmissionManagement\Actions;

use App\Models\User;
use App\Modules\School\AdmissionManagement\Enums\AdmissionStatus;
use App\Modules\School\AdmissionManagement\Models\Admission;
use App\Modules\School\StudentManagement\Actions\CreateGuardian;
use App\Modules\School\StudentManagement\Actions\CreateStudentProfile;
use App\Modules\School\StudentManagement\Actions\EnrolStudent;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\StudentManagement\Models\Guardian;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use App\Modules\School\UserManagement\Actions\CreateSchoolUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AcceptAdmission
{
    public bool $isNewUser = false;

    public function __construct(
        private readonly CreateSchoolUser $createSchoolUser,
        private readonly CreateStudentProfile $createStudentProfile,
        private readonly CreateGuardian $createGuardian,
        private readonly EnrolStudent $enrolStudent,
    ) {}

    public function handle(Admission $admission): User
    {
        $user = DB::transaction(function () use ($admission) {
            $application = $admission->admissionApplication;

            // Find existing user by email (cross-school) or create a new one
            $user = User::withoutGlobalScopes()->where('email', $application->email)->first();

            if (! $user) {
                $this->isNewUser = true;
                $user = $this->createSchoolUser->handle([
                    'name'              => $application->first_name . ' ' . $application->last_name,
                    'email'             => $application->email,
                    'password'          => Str::password(16),
                    'email_verified_at' => now(),
                ]);
            }

            // Attach to current school/tenant
            $user->attachCurrentSchool();

            // Create student profile if one doesn't already exist for this user+school
            $studentProfile = StudentProfile::where('user_id', $user->id)->first();

            if (! $studentProfile) {
                $studentProfile = $this->createStudentProfile->handle([
                    'user_id'        => $user->id,
                    'student_no'     => StudentProfile::generateStudentNo(),
                    'gender'         => $application->gender instanceof \BackedEnum
                                            ? $application->gender->value
                                            : $application->gender,
                    'date_of_birth'  => $application->date_of_birth,
                    'admission_date' => now()->toDateString(),
                    'status'         => 'active',
                    'is_active'      => true,
                ]);
            }

            // Create primary guardian from application guardian info
            if ($application->guardian_email) {
                $guardianUser = User::withoutGlobalScopes()->where('email', $application->guardian_email)->first();

                if (! $guardianUser) {
                    $guardianUser = $this->createSchoolUser->handle([
                        'name'              => $application->guardian_name,
                        'email'             => $application->guardian_email,
                        'password'          => Str::password(16),
                        'email_verified_at' => now(),
                    ]);
                }

                $guardianUser->attachCurrentSchool();

                $alreadyGuardian = Guardian::where('student_id', $user->id)
                    ->where('guardian_id', $guardianUser->id)
                    ->exists();

                if (! $alreadyGuardian) {
                    $this->createGuardian->handle($studentProfile, [
                        'guardian_id'  => $guardianUser->id,
                        'relationship' => $application->guardian_relationship instanceof \BackedEnum
                                            ? $application->guardian_relationship->value
                                            : $application->guardian_relationship,
                        'is_primary'   => true,
                    ]);
                }
            }

            // Enroll in academic class if specified on the admission
            if ($admission->academic_class_id) {
                $alreadyEnrolled = AcademicStudent::where('academic_class_id', $admission->academic_class_id)
                    ->where('user_id', $user->id)
                    ->exists();

                if (! $alreadyEnrolled) {
                    $this->enrolStudent->handle([
                        'academic_class_id' => $admission->academic_class_id,
                        'user_id'           => $user->id,
                        'enrolled_at'       => now()->toDateString(),
                        'status'            => EnrollmentStatus::ENROLLED->value,
                        'is_active'         => true,
                    ]);
                }
            }

            // Mark admission as accepted
            $admission->update([
                'status'             => AdmissionStatus::ACCEPTED->value,
                'status_at'          => now(),
                'student_profile_id' => $studentProfile->id,
            ]);

            // Link student profile to the application
            $application->update(['student_profile_id' => $studentProfile->id]);

            return $user;
        });

        return $user;
    }
}


