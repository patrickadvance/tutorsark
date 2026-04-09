<?php

namespace App\Modules\School\AdmissionManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\AdmissionManagement\Actions\AcceptAdmission;
use App\Modules\School\AdmissionManagement\Enums\AdmissionStatus;
use App\Modules\School\AdmissionManagement\Models\Admission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdmissionResponseController extends Controller
{
    public function show(string $token): Response
    {
        $admission = Admission::with(['admissionApplication', 'schoolClass', 'academicSession'])
            ->where('acceptance_token', $token)
            ->firstOrFail();

        $school = tenant();

        return Inertia::render('school/modules/admission-management/admissions/Respond', [
            'admission' => [
                'uuid'                => $admission->uuid,
                'admission_number'    => $admission->admission_number,
                'status'              => $admission->status instanceof AdmissionStatus
                                            ? $admission->status->value
                                            : $admission->status,
                'status_at'           => $admission->status_at?->toISOString(),
                'acceptance_deadline' => $admission->acceptance_deadline?->toDateString(),
                'is_expired'          => $admission->acceptance_deadline
                                            && now()->isAfter($admission->acceptance_deadline->endOfDay())
                                            && $admission->status === AdmissionStatus::OFFERED,
                'school_class'        => $admission->schoolClass?->only(['id', 'name']),
                'academic_session'    => $admission->academicSession?->only(['id', 'name', 'code']),
                'applicant'           => $admission->admissionApplication ? [
                    'first_name' => $admission->admissionApplication->first_name,
                    'last_name'  => $admission->admissionApplication->last_name,
                    'email'      => $admission->admissionApplication->email,
                ] : null,
            ],
            'school' => [
                'name'    => $school?->name ?? config('app.name'),
                'email'   => $school?->email,
                'phone'   => $school?->phone,
                'address' => $school?->address,
            ],
        ]);
    }

    public function accept(Request $request, string $token, AcceptAdmission $action): RedirectResponse
    {
        /** @var Admission $admission */
        $admission = Admission::where('acceptance_token', $token)->firstOrFail();

        $currentStatus = $admission->status instanceof AdmissionStatus
            ? $admission->status
            : AdmissionStatus::tryFrom($admission->status);

        if ($currentStatus !== AdmissionStatus::OFFERED) {
            return redirect()->route('school.admission-management.admissions.respond', $token)
                ->with('error', 'This admission offer is no longer available.');
        }

        if ($admission->acceptance_deadline && now()->isAfter($admission->acceptance_deadline->endOfDay())) {
            $admission->update(['status' => AdmissionStatus::EXPIRED->value, 'status_at' => now()]);

            return redirect()->route('school.admission-management.admissions.respond', $token)
                ->with('error', 'The acceptance deadline has passed. Please contact the school.');
        }

        try {
            $action->handle($admission);
        } catch (\RuntimeException $e) {
            return redirect()->route('school.admission-management.admissions.respond', $token)
                ->with('error', $e->getMessage());
        }

        $message = $action->isNewUser
            ? 'Congratulations! Your admission has been accepted. Your student account has been created — check your email for a link to set your password and access the portal.'
            : 'Congratulations! Your admission has been accepted. You can now log in with your existing account.';

        return redirect()->route('school.admission-management.admissions.respond', $token)
            ->with('success', $message);
    }

    public function reject(Request $request, string $token): RedirectResponse
    {
        /** @var Admission $admission */
        $admission = Admission::where('acceptance_token', $token)->firstOrFail();

        $currentStatus = $admission->status instanceof AdmissionStatus
            ? $admission->status
            : AdmissionStatus::tryFrom($admission->status);

        if ($currentStatus !== AdmissionStatus::OFFERED) {
            return redirect()->route('school.admission-management.admissions.respond', $token)
                ->with('error', 'This admission offer is no longer available.');
        }

        $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $admission->update([
            'status'    => AdmissionStatus::REJECTED->value,
            'status_at' => now(),
            'notes'     => $request->reason
                            ? (($admission->notes ? $admission->notes . "\n\n" : '') . 'Declined by applicant: ' . $request->reason)
                            : $admission->notes,
        ]);

        return redirect()->route('school.admission-management.admissions.respond', $token)
            ->with('info', 'You have declined the admission offer. Contact the school if you change your mind.');
    }
}
