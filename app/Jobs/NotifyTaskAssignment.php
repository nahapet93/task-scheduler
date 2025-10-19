<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Task;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

final class NotifyTaskAssignment implements ShouldQueue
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
        // Simulate notification (in production, this would send emails, push notifications, etc.)
        Log::info('Task assignment notification sent', [
            'task_id' => $this->task->id,
            'task_title' => $this->task->title,
            'assigned_to' => $this->task->assigned_to,
            'assigned_user_name' => $this->task->assignedUser->name ?? 'Unknown',
            'start_date' => $this->task->start_date->toDateString(),
            'end_date' => $this->task->end_date->toDateString(),
        ]);

        // In a real application, you would:
        // - Send an email notification using Laravel's Mail facade
        // - Send a push notification via a service like Firebase or Pusher
        // - Send a Slack/Discord notification
        // - Create an in-app notification record
    }
}
