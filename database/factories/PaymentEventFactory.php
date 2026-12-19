<?php

namespace Database\Factories;

use App\Enums\PaymentEventStatus;
use App\Enums\PaymentEventType;
use App\Models\PaymentEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentEvent>
 */
class PaymentEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => 'evt_'.fake()->unique()->numerify('##########'),
            'contribution_reference' => 'c_'.fake()->numerify('######'),
            'type' => PaymentEventType::PaymentSucceeded,
            'amount_cents' => fake()->numberBetween(500, 10000),
            'provider_created_at' => now()->subDay()->getTimestamp(),
            'status' => PaymentEventStatus::Pending,
            'processed_at' => null,
            'failure_code' => null,
        ];
    }

    public function processed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentEventStatus::Processed,
            'processed_at' => now(),
            'failure_code' => null,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentEventStatus::Rejected,
            'processed_at' => now(),
            'failure_code' => 'invalid_reference',
        ]);
    }

    public function refunded(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => PaymentEventType::PaymentRefunded,
        ]);
    }
}
