<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Models\Task;

final class DeleteTaskAction
{
    /**
     * Delete a task.
     */
    public function execute(Task $task): void
    {
        $task->delete();
    }
}
