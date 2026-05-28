<?php

namespace App\Modules\School\LibraryManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IssueBookLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'book_copy_id' => ['required', 'integer', 'exists:book_copies,id'],
            'member_id'    => ['required', 'integer', 'exists:library_members,id'],
            'due_date'     => ['required', 'date', 'after:today'],
            'notes'        => ['nullable', 'string', 'max:1000'],
        ];
    }
}
