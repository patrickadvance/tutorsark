<?php

namespace App\Modules\Universal\FormManagement\Actions;

use App\Modules\Universal\FormManagement\Enums\FormStatus;
use App\Modules\Universal\FormManagement\Models\Form;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DuplicateForm
{
    public function handle(Form $form): Form
    {
        $newForm = $form->replicate([
            'uuid',
            'slug',
            'reference_code',
            'status',
            'status_by',
            'status_at',
            'is_active',
        ]);

        $newForm->title = $form->title . ' (Copy)';
        $newForm->slug = $this->generateUniqueSlug($form);
        $newForm->reference_code = 'FORM-' . strtoupper(Str::random(8)) . '-' . now()->format('Ymd');
        $newForm->status = FormStatus::DRAFT;
        $newForm->is_active = false;
        $newForm->created_by = Auth::id();
        $newForm->save();

        // Duplicate all form fields
        foreach ($form->fields as $field) {
            $newField = $field->replicate(['uuid']);
            $newField->form_id = $newForm->id;
            $newField->save();
        }

        return $newForm->load('fields');
    }

    private function generateUniqueSlug(Form $form): string
    {
        $baseSlug = Str::slug($form->title . '-copy');
        $slug = $baseSlug;
        $counter = 1;

        while (Form::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
