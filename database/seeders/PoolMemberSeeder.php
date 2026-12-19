<?php

namespace Database\Seeders;

use App\Models\Pool;
use App\Models\PoolMember;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PoolMemberSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's pool members.
     */
    public function run(): void
    {
        $pool = Pool::query()->where('name', 'Team Pool')->firstOrFail();

        PoolMember::factory()->create([
            'pool_id' => $pool->id,
            'name' => 'Athlete One',
            'weight' => 1,
        ]);

        PoolMember::factory()->create([
            'pool_id' => $pool->id,
            'name' => 'Athlete Two',
            'weight' => 1,
        ]);

        PoolMember::factory()->create([
            'pool_id' => $pool->id,
            'name' => 'Athlete Three',
            'weight' => 2,
        ]);
    }
}
