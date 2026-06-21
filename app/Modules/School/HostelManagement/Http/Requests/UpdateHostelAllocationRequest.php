<?php

namespace App\Modules\School\HostelManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHostelAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bed_number' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
