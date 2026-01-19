<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Enums\CategoryEnum;
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Loop through each category in the CategoryEnum
        foreach (CategoryEnum::cases() as $categoryEnum) {
            Category::updateOrCreate(
                [
                    'slug' => $categoryEnum->value,
                ],
                [
                    'name' => $categoryEnum->label(),
                    'description' => $categoryEnum->description(),
                    'slug' => $categoryEnum->value,
                    'active' => true,
                    'parent_id' => null,
                    'context' => [
                        'type' => 'system',
                        'seeded_at' => now()->toDateTimeString(),
                    ],
                ]
            );
        }

        $this->command->info('✓ Seeded ' . count(CategoryEnum::cases()) . ' system categories.');
    }
}
