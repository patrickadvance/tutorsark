<?php

namespace App\Modules\School\FormManagement\Actions;

use App\Modules\School\FormManagement\Models\FormField;

class UpdateFormField
{
    public function handle(FormField $formField, array $data): FormField
    {
        $formField->update($data);

        return $formField->fresh();
    }
}
