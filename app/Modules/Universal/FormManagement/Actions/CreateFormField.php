<?php

namespace App\Modules\Universal\FormManagement\Actions;

use App\Modules\Universal\FormManagement\Models\Form;
use App\Modules\Universal\FormManagement\Models\FormField;

class CreateFormField
{
    public function handle(Form $form, array $data): FormField
    {
        return $form->fields()->create($data);
    }
}
