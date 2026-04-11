<?php

namespace App\Modules\Universal\FormManagement\Actions;

use App\Modules\Universal\FormManagement\Models\Form;
use App\Modules\Universal\FormManagement\Models\FormField;

class SyncFormFields
{
    public function handle(Form $form, array $fields): void
    {
        $existingUuids  = $form->fields()->pluck('uuid')->toArray();
        $submittedUuids = [];

        foreach ($fields as $index => $fieldData) {
            $fieldData['order'] = $fieldData['order'] ?? $index;
            $uuid               = $fieldData['uuid'] ?? null;
            unset($fieldData['uuid']);

            if ($uuid && in_array($uuid, $existingUuids)) {
                // Use model update (not query builder) so Eloquent casts
                // (array → JSON) are applied to fields like options and allowed_types.
                /** @var FormField|null $field */
                $field = $form->fields()->where('uuid', $uuid)->first();
                $field?->update($fieldData);
                $submittedUuids[] = $uuid;
            } else {
                $form->fields()->create($fieldData);
            }
        }

        $removedUuids = array_diff($existingUuids, $submittedUuids);
        if (! empty($removedUuids)) {
            $form->fields()->whereIn('uuid', $removedUuids)->delete();
        }
    }
}
