<?php

namespace App\Modules\School\AnnouncementManagement\Http\Requests;

use App\Modules\School\AnnouncementManagement\Enums\AnnouncementType;
use App\Modules\School\AnnouncementManagement\Models\Announcement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Announcement::class);
    }

    public function rules(): array
    {
        return [
            'title'           => ['required', 'string', 'max:255'],
            'body'            => ['required', 'string', 'max:10000'],
            'type'            => ['required', Rule::enum(AnnouncementType::class)],
            'target_audience' => ['required', 'array', 'min:1'],
            'target_audience.*' => ['required', 'string', Rule::in(['all', 'staff', 'students', 'parents'])],
            'send_email'      => ['boolean'],
        ];
    }
}
