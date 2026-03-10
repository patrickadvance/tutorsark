<?php

namespace App\Modules\Universal\FormManagement\Actions;

use App\Modules\Universal\FormManagement\Models\FormField;

class UpdateFormField
{
    public function handle(FormField $formField, array $data): FormField
    {
        $formField->update($data);

        return $formField->fresh();
    }
}
