<?php

namespace App\Modules\School\LibraryManagement\Http\Requests;

use App\Modules\School\LibraryManagement\Enums\BookCategory;
use App\Modules\School\LibraryManagement\Enums\BookGenre;
use App\Modules\School\LibraryManagement\Enums\BookLanguage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookRequest extends FormRequest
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
            'isbn'           => ['required', 'string', 'max:30'],
            'publisher'      => ['required', 'string', 'max:255'],
            'edition'        => ['required', 'string', 'max:100'],
            'published_year' => ['required', 'integer', 'min:1000', 'max:' . date('Y')],
            'language'       => ['required', Rule::enum(BookLanguage::class)],
            'pages'          => ['nullable', 'integer', 'min:1', 'max:9999'],
            'genre'          => ['nullable', 'array'],
            'genre.*'        => [Rule::in(BookGenre::values())],
            'category'       => ['required', Rule::enum(BookCategory::class)],
            'call_number'    => ['nullable', 'string', 'max:100'],
            'cover_image'    => ['nullable', 'string', 'max:500'],
            'external_url'   => ['nullable', 'url', 'max:500'],
            'description'    => ['nullable', 'string', 'max:3000'],
            'is_active'      => ['boolean'],
        ];
    }
}
