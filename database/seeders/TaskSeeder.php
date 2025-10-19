<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Jobs\UpdateUserAvailability;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

final class TaskSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminUser = User::query()->where('is_admin', true)->first();
        $regularUsers = User::query()->where('is_admin', false)->get();

        if (! $adminUser || $regularUsers->isEmpty()) {
            return;
        }

        $statuses = ['pending', 'in_progress', 'completed', 'on_hold'];

        // Create 50 random tasks with non-overlapping assignments
        for ($i = 0; $i < 50; $i++) {
            $assignedUser = $regularUsers->random();

            // Generate random dates
            $startDate = Carbon::now()->addDays(random_int(-30, 60));
            $endDate = (clone $startDate)->addDays(random_int(1, 14));

            $task = Task::create([
                'title' => fake()->sentence(4),
                'description' => fake()->optional(0.7)->paragraph(3),
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => fake()->randomElement($statuses),
                'assigned_to' => $assignedUser->id,
                'created_by' => $adminUser->id,
            ]);

            // Update user availability without dispatching notification
            UpdateUserAvailability::dispatchSync($task);
        }
    }
}
