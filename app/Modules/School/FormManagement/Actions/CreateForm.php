<?php

namespace App\Modules\School\FormManagement\Actions;

use App\Models\School;
use App\Modules\School\FormManagement\Enums\FormStatus;
use App\Modules\School\FormManagement\Enums\FormType;
use App\Modules\School\FormManagement\Models\Form;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CreateForm
{
    public function handle(School $school, array $data): Form
    {
        $data['slug']           = $data['slug'] ?? Str::slug($data['title']);
        $data['status']         = $data['status'] ?? FormStatus::DRAFT->value;
        $data['form_type']      = $data['form_type'] ?? FormType::CUSTOM->value;
        $data['school_id']      = $school->getKey();
        $data['created_by']     = $data['created_by'] ?? Auth::id();
        $data['reference_code'] = $data['reference_code'] ?? 'FORM-' . strtoupper(Str::random(8)) . '-' . now()->format('Ymd');

        return Form::create($data);
    }
}
