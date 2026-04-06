<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\School\FeesManagement\Enums\FeeInvoiceStatus;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<FeeInvoice>
 */
class FeeInvoiceFactory extends Factory
{
    protected $model = FeeInvoice::class;

    public function definition(): array
    {
        return [
            'user_id'              => User::factory(),
            'academic_student_id'  => null,
            'academic_session_id'  => AcademicSession::factory(),
            'term_id'              => Term::factory(),
            'status'               => FeeInvoiceStatus::PENDING->value,
            'due_date'             => null,
            'notes'                => $this->faker->optional(0.2)->sentence(),
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => ['status' => FeeInvoiceStatus::PAID->value]);
    }

    public function partial(): static
    {
        return $this->state(fn () => ['status' => FeeInvoiceStatus::PARTIAL->value]);
    }
}
