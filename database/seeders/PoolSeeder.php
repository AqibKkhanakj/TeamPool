<?php

namespace Database\Seeders;

use App\Models\Pool;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PoolSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's pools.
     */
    public function run(): void
    {
        Pool::factory()->create([
            'name' => 'Team Pool',
            'period_start' => now()->subDays(30)->startOfDay(),
            'period_end' => now()->subDay()->endOfDay(),
        ]);
    }
}
