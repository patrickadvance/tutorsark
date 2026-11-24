<?php

namespace Database\Factories;

use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Term>
 */
class TermFactory extends Factory
{
    protected $model = Term::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->startOfMonth();

        return [
            'academic_session_id' => AcademicSession::factory(),
            'name' => fake()->randomElement(['First Term', 'Second Term', 'Third Term']),
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addMonths(3)->toDateString(),
        ];
    }
}
