<?php

namespace App\Modules\School\LibraryManagement\Http\Requests;

use App\Modules\School\LibraryManagement\Enums\BookCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookCopyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'barcode'          => ['required', 'string', 'max:100', 'unique:book_copies,barcode'],
            'condition'        => ['required', 'string', Rule::in(BookCondition::values())],
            'source'           => ['required', 'string', Rule::in(['purchased', 'donated'])],
            'acquisition_date' => ['nullable', 'date'],
            'cost'             => ['nullable', 'numeric', 'min:0'],
            'notes'            => ['nullable', 'string', 'max:1000'],
        ];
    }
}
