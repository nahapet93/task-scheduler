<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Task;
use App\Models\UserAvailability;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

final class UpdateUserAvailability implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Task $task
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Delete existing availability record for this task if it exists
        UserAvailability::query()->where('task_id', $this->task->id)->delete();

        // Create new availability record
        UserAvailability::create([
            'user_id' => $this->task->assigned_to,
            'start_date' => $this->task->start_date,
            'end_date' => $this->task->end_date,
            'task_id' => $this->task->id,
        ]);

        Log::info('User availability updated for task', [
            'task_id' => $this->task->id,
            'user_id' => $this->task->assigned_to,
        ]);

        // Dispatch notification job
        NotifyTaskAssignment::dispatch($this->task);
    }
}
