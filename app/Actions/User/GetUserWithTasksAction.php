<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Models\User;

final class GetUserWithTasksAction
{
    /**
     * Get a user with their tasks and availability.
     */
    public function execute(User $user): User
    {
        return $user->load(['assignedTasks', 'availability']);
    }
}
