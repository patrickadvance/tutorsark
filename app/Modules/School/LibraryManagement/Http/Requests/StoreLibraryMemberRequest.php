<?php

namespace App\Modules\School\LibraryManagement\Http\Requests;

use App\Modules\School\LibraryManagement\Enums\LibraryMemberType;
use App\Modules\School\LibraryManagement\Models\Library;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLibraryMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Library $library */
        $library = $this->route('library');

        return [
            'user_id'                => [
                'required', 'integer', 'exists:users,id',
                Rule::unique('library_members', 'user_id')->where('library_id', $library->id),
            ],
            'member_type'            => ['required', 'string', Rule::in(LibraryMemberType::values())],
            'membership_expiry_date' => ['nullable', 'date', 'after:today'],
        ];
    }
}
