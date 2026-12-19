<?php

namespace Database\Factories;

use App\Models\AllocationLine;
use App\Models\AllocationRun;
use App\Models\PoolMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AllocationLine>
 */
class AllocationLineFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'allocation_run_id' => AllocationRun::factory(),
            'pool_member_id' => PoolMember::factory(),
            'amount_cents' => fake()->numberBetween(100, 5000),
        ];
    }
}
