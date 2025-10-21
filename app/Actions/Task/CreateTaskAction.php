<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Jobs\UpdateUserAvailability;
use App\Models\Task;

final class CreateTaskAction
{
    /**
     * Create a new task.
     *
     * @param array $data
     */
    public function execute(array $data, int $createdBy): Task
    {
        $task = Task::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'status' => $data['status'],
            'assigned_to' => $data['assigned_to'],
            'created_by' => $createdBy,
        ]);

        // Dispatch job to update user availability
        UpdateUserAvailability::dispatch($task);

        return $task->load(['assignedUser', 'creator']);
    }
}
