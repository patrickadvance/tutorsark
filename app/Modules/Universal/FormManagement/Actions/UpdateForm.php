<?php

namespace App\Modules\Universal\FormManagement\Actions;

use App\Modules\Universal\FormManagement\Models\Form;
use Illuminate\Support\Str;

class UpdateForm
{
    public function handle(Form $form, array $data): Form
    {
        if (isset($data['title']) && ! isset($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $form->update($data);

        return $form->fresh();
    }
}
