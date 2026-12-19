<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's users.
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
        ]);

        User::factory()->fan()->create([
            'name' => 'Fan One',
            'email' => 'fan.one@example.com',
        ]);

        User::factory()->fan()->create([
            'name' => 'Fan Two',
            'email' => 'fan.two@example.com',
        ]);
    }
}
