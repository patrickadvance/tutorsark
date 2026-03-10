<?php

namespace App\Modules\Universal\FormManagement\Actions;

use App\Modules\Universal\FormManagement\Models\FormField;

class DuplicateFormField
{
    public function handle(FormField $formField): FormField
    {
        $newField = $formField->replicate(['uuid']);

        $newField->label = $formField->label . ' (Copy)';
        $newField->name = $this->generateUniqueName($formField);
        $newField->order = $formField->form->fields()->max('order') + 1;
        $newField->save();

        return $newField->load('inputType');
    }

    private function generateUniqueName(FormField $formField): string
    {
        $baseName = $formField->name . '_copy';
        $name = $baseName;
        $counter = 1;

        while ($formField->form->fields()->where('name', $name)->exists()) {
            $name = $baseName . '_' . $counter;
            $counter++;
        }

        return $name;
    }
}
