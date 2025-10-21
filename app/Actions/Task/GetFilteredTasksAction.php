<?php

declare(strict_types=1);

namespace App\Actions\Task;

use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class GetFilteredTasksAction
{
    /**
     * Get filtered and paginated tasks.
     *
     * @param array $filters
     */
    public function execute(User $user, array $filters = []): LengthAwarePaginator
    {
        $query = Task::query()
            ->with(['assignedUser', 'creator'])
            ->forUser($user);

        // Filter by status
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Filter by assigned user
        if (isset($filters['assigned_to'])) {
            $query->where('assigned_to', $filters['assigned_to']);
        }

        // Filter by due date
        if (isset($filters['due_date'])) {
            $query->whereDate('end_date', '<=', $filters['due_date']);
        }

        // Search by title or description
        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Sort by created_at or due date
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $filters['per_page'] ?? 15;

        return $query->paginate($perPage);
    }
}
