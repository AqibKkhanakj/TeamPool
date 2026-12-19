<?php

namespace Database\Factories;

use App\Models\Pool;
use App\Models\PoolMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PoolMember>
 */
class PoolMemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pool_id' => Pool::factory(),
            'name' => fake()->name(),
            'weight' => fake()->numberBetween(0, 5),
        ];
    }
}
