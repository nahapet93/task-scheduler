<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

final class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create admin user with specified password
        User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('Pa$w0rd'),
        ]);

        // Create regular test user with specified password
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('Pa$w0rd'),
        ]);

        // Create 20 random regular users with specified password
        User::factory()->count(20)->create([
            'password' => Hash::make('Pa$w0rd'),
        ]);

        // Seed tasks
        $this->call(TaskSeeder::class);
    }
}
