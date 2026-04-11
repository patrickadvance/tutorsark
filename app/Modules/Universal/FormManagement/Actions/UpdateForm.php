<?php

namespace App\Modules\Universal\FormManagement\Actions;

use App\Modules\Universal\FormManagement\Models\Form;
use Illuminate\Support\Str;

class UpdateForm
{
    public function handle(Form $form, array $data): Form
    {
        if (isset($data['title']) && ! isset($data['slug'])) {
            $data['slug'] = $this->generateUniqueSlug($data['title'], $form->id);
        }

        $form->update($data);

        return $form->fresh();
    }

    private function generateUniqueSlug(string $title, int $excludeId): string
    {
        $baseSlug = Str::slug($title);
        $slug     = $baseSlug;
        $counter  = 1;

        while (Form::where('slug', $slug)->where('id', '!=', $excludeId)->withTrashed()->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
