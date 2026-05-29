<?php

namespace App\Modules\School\FormManagement\Actions;

use App\Modules\School\FormManagement\Models\Form;
use App\Modules\School\FormManagement\Models\FormField;

class CreateFormField
{
    public function handle(Form $form, array $data): FormField
    {
        return $form->fields()->create($data);
    }
}
