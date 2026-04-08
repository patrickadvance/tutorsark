<?php

namespace App\Modules\School\SubjectManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTextbookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'          => ['required', 'string', 'max:255'],
            'author'         => ['required', 'string', 'max:255'],
            'isbn'           => ['required', 'string', 'max:50'],
            'edition'        => ['required', 'string', 'max:100'],
            'publisher'      => ['required', 'string', 'max:255'],
            'published_year' => ['required', 'integer', 'min:1900', 'max:' . (date('Y') + 1)],
            'description'    => ['nullable', 'string', 'max:2000'],
            'external_url'   => ['nullable', 'url', 'max:2048'],
            'is_active'      => ['boolean'],
        ];
    }
}
