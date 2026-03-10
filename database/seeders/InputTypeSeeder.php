<?php

namespace Database\Seeders;

use App\Modules\Universal\FormManagement\Enums\InputTypeEnum;
use App\Modules\Universal\FormManagement\Models\InputType;
use Illuminate\Database\Seeder;

class InputTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (InputTypeEnum::cases() as $type) {
            InputType::updateOrCreate(
                ['name' => $type->value],
                [
                    'label'       => $type->label(),
                    'html_type'   => $type->value,
                    'description' => $type->description(),
                    'has_options' => $type->hasOptions(),
                    'active'      => true,
                ],
            );
        }
    }
}
