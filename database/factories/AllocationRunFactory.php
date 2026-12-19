<?php

namespace Database\Factories;

use App\Models\AllocationRun;
use App\Models\Pool;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AllocationRun>
 */
class AllocationRunFactory extends Factory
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
            'created_by' => User::factory()->admin(),
            'supersedes_id' => null,
            'total_cents' => 10000,
            'input_snapshot' => [
                'members' => [],
                'paid_total_cents' => 10000,
            ],
            'reason' => null,
        ];
    }
}
