<?php

namespace App\Modules\School\LibraryManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'book_id'    => ['required', 'integer', 'exists:books,id'],
            'member_id'  => ['required', 'integer', 'exists:library_members,id'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ];
    }
}
