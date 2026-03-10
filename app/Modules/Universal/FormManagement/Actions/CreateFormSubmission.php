<?php

namespace App\Modules\Universal\FormManagement\Actions;

use App\Models\User;
use App\Modules\Universal\FormManagement\Models\Form;
use App\Modules\Universal\FormManagement\Models\FormSubmission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CreateFormSubmission
{
    public function handle(Form $form, ?User $user, array $responses, array $extra = []): FormSubmission
    {
        return DB::transaction(function () use ($form, $user, $responses, $extra) {
            $submission = $form->submissions()->create([
                'submitted_by'   => $user?->id,
                'reference_code' => FormSubmission::generateReferenceCode(),
                'status'         => 'submitted',
                'submitted_at'   => now(),
            ]);

            foreach ($responses as $fieldId => $value) {
                if ($value instanceof UploadedFile) {
                    // Single file upload — normalise to array for consistent JSON format
                    $value = json_encode([$this->storeFile($form, $value)]);
                } elseif (is_array($value) && ! empty($value) && $value[array_key_first($value)] instanceof UploadedFile) {
                    // Multiple file uploads
                    $value = json_encode(array_values(
                        array_map(fn (UploadedFile $f) => $this->storeFile($form, $f), $value)
                    ));
                } elseif (is_array($value)) {
                    $value = json_encode($value);
                }

                $submission->responses()->create([
                    'form_field_id' => $fieldId,
                    'value'         => $value,
                ]);
            }

            $submission->storeContext();

            if (! empty($extra['metadata'])) {
                $submission->storeMetadata($extra['metadata']);
            }

            $submission->load('responses.field');

            $submission->sendNotificationIfEnabled();

            return $submission;
        });
    }

    /**
     * Store an uploaded file and return its metadata array.
     */
    private function storeFile(Form $form, UploadedFile $file): array
    {
        $path = Storage::putFile('form_submissions/' . $form->uuid, $file);

        return [
            'path'          => $path,
            'original_name' => $file->getClientOriginalName(),
            'size'          => $file->getSize(),
            'mime_type'     => $file->getMimeType(),
        ];
    }
}
