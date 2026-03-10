<?php

namespace App\Modules\Universal\FormManagement\Actions;

use App\Modules\Universal\FormManagement\Enums\FormStatus;
use App\Modules\Universal\FormManagement\Models\Form;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CreateForm
{
    public function handle(Model $formable, array $data): Form
    {
        $data['slug']           = $data['slug'] ?? Str::slug($data['title']);
        $data['status']         = $data['status'] ?? FormStatus::DRAFT->value;
        $data['created_by']     = $data['created_by'] ?? Auth::id();
        $data['reference_code'] = $data['reference_code'] ?? 'FORM-' . strtoupper(Str::random(8)) . '-' . now()->format('Ymd');

        return $formable->forms()->create($data);
    }
}
