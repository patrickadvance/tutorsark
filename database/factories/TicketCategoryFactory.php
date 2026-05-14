<?php

namespace Database\Factories;

use App\Modules\Universal\SupportManagement\Models\TicketCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketCategory>
 */
class TicketCategoryFactory extends Factory
{
    protected $model = TicketCategory::class;

    public function definition(): array
    {
        return [
            'name'       => fake()->words(2, true),
            'slug'       => fake()->unique()->slug(2),
            'is_active'  => true,
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }
}

