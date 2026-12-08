<?php

namespace Database\Factories;

use App\Enums\ReadingPlanStatus;
use App\Models\ReadingPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReadingPlan>
 */
class ReadingPlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = fake()->randomElement(ReadingPlanStatus::cases());

        return [

            'target_date' => fake()->dateTimeBetween('now', '+30 days'),
            'status' => $status,
            'completed_at' => $status === ReadingPlanStatus::COMPLETED
                ? fake()->dateTimeBetween('-30 days', 'now')
                : null,
        ];
    }
}
