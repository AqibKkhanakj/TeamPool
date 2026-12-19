<?php

namespace Database\Factories;

use App\Enums\ContributionStatus;
use App\Models\Contribution;
use App\Models\Pool;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contribution>
 */
class ContributionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => 'c_'.fake()->unique()->numerify('######'),
            'user_id' => User::factory()->fan(),
            'pool_id' => Pool::factory(),
            'amount_cents' => fake()->numberBetween(500, 10000),
            'status' => ContributionStatus::Pending,
            'paid_at' => null,
            'refunded_at' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ContributionStatus::Pending,
            'paid_at' => null,
            'refunded_at' => null,
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ContributionStatus::Paid,
            'paid_at' => now()->subDays(2),
            'refunded_at' => null,
        ]);
    }

    public function refunded(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ContributionStatus::Refunded,
            'paid_at' => now()->subDays(4),
            'refunded_at' => now()->subDays(2),
        ]);
    }
}
