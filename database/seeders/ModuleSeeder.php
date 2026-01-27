<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Enums\ModuleEnum;
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Loop through each module in the ModuleEnum
        foreach (ModuleEnum::cases() as $moduleEnum) {
            Module::updateOrCreate(
                [
                    'name' => $moduleEnum->label(),
                    'slug' => Str::slug($moduleEnum->value),
                ],
                [
                    'name' => $moduleEnum->label(),
                    'description' => $moduleEnum->description(),
                    'slug' => Str::slug($moduleEnum->value),
                    'active' => true,
                    'parent_id' => null,
                    'context' => [
                        'type' => 'system',
                        'seeded_at' => now()->toDateTimeString(),
                    ],
                ]
            );
        }

        $this->command->info('✓ Seeded '.count(ModuleEnum::cases()).' system modules.');
    }
}
