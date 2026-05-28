<?php

namespace App\Modules\School\LibraryManagement\Http\Requests;

use App\Modules\School\LibraryManagement\Enums\LibraryMemberStatus;
use App\Modules\School\LibraryManagement\Enums\LibraryMemberType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLibraryMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'member_type'             => ['required', 'string', Rule::in(LibraryMemberType::values())],
            'membership_expiry_date'  => ['nullable', 'date'],
            'status'                  => ['required', 'string', Rule::in(LibraryMemberStatus::values())],
        ];
    }
}
