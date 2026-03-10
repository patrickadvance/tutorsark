<?php

namespace App\Modules\Universal\FormManagement\Actions;

use App\Modules\Universal\FormManagement\Enums\SubmissionStatus;
use App\Modules\Universal\FormManagement\Models\FormSubmission;
use Illuminate\Support\Facades\Auth;

class UpdateFormSubmission
{
    public function handle(FormSubmission $submission, array $data): FormSubmission
    {
        if (isset($data['status'])) {
            $newStatus = $data['status'] instanceof SubmissionStatus
                ? $data['status']
                : SubmissionStatus::from($data['status']);

            $submission->changeStatus(
                newStatus: $newStatus,
                changedBy: Auth::user(),
                reason: $data['status_reason'] ?? null,
            );

            unset($data['status'], $data['status_reason']);
        }

        if (! empty($data)) {
            $submission->update($data);
        }

        return $submission->fresh();
    }
}
