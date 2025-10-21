<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Jobs\UpdateUserAvailability;
use App\Models\Task;

final class UpdateTaskAction
{
    /**
     * Update an existing task.
     *
     * @param array<string, mixed>  $data
     */
    public function execute(Task $task, array $data): Task
    {
        $task->update($data);

        // Dispatch job to update user availability if assignment or dates changed
        if (isset($data['assigned_to']) || isset($data['start_date']) || isset($data['end_date'])) {
            $refreshedTask = $task->fresh();
            if ($refreshedTask !== null) {
                UpdateUserAvailability::dispatch($refreshedTask);
            }
        }

        return $task->load(['assignedUser', 'creator']);
    }
}
