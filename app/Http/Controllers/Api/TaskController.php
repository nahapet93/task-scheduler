<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Jobs\UpdateUserAvailability;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class TaskController extends Controller
{
    /**
     * Display a listing of tasks with filtering and searching.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Task::query()
            ->with(['assignedUser', 'creator']);

        // Filter by status
        if ($request->filled('status')) {
            /** @var string $status */
            $status = $request->input('status');
            $query->where('status', $status);
        }

        // Filter by assigned user
        if ($request->filled('assigned_to')) {
            /** @var int $assignedTo */
            $assignedTo = $request->input('assigned_to');
            $query->where('assigned_to', $assignedTo);
        }

        // Filter by due date
        if ($request->filled('due_date')) {
            /** @var string $dueDate */
            $dueDate = $request->input('due_date');
            $query->whereDate('end_date', '<=', $dueDate);
        }

        // Search by title or description
        if ($request->filled('search')) {
            /** @var string $search */
            $search = $request->input('search');
            $query->where(function (Builder $q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Sort by created_at or due date
        /** @var string $sortBy */
        $sortBy = $request->input('sort_by', 'created_at');
        /** @var string $sortOrder */
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        /** @var int $perPage */
        $perPage = $request->input('per_page', 15);
        $tasks = $query->paginate($perPage);

        return TaskResource::collection($tasks);
    }

    /**
     * Store a newly created task.
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $validated = $request->validated();

        /** @var User $user */
        $user = $request->user();

        $task = Task::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'status' => $validated['status'],
            'assigned_to' => $validated['assigned_to'],
            'created_by' => $user->id,
        ]);

        // Dispatch job to update user availability
        UpdateUserAvailability::dispatch($task);

        $task->load(['assignedUser', 'creator']);

        return response()->json([
            'task' => new TaskResource($task),
            'message' => 'Task created successfully',
        ], 201);
    }

    /**
     * Display the specified task.
     */
    public function show(Task $task): JsonResponse
    {
        $task->load(['assignedUser', 'creator']);

        return response()->json([
            'task' => new TaskResource($task),
        ]);
    }

    /**
     * Update the specified task.
     */
    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        $task->update($request->validated());

        // Dispatch job to update user availability if assignment or dates changed
        if ($request->has(['assigned_to', 'start_date', 'end_date'])) {
            $refreshedTask = $task->fresh();
            if ($refreshedTask !== null) {
                UpdateUserAvailability::dispatch($refreshedTask);
            }
        }

        $task->load(['assignedUser', 'creator']);

        return response()->json([
            'task' => new TaskResource($task),
            'message' => 'Task updated successfully',
        ]);
    }

    /**
     * Remove the specified task.
     */
    public function destroy(Task $task): JsonResponse
    {
        if (! request()->user()?->is_admin) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        $task->delete();

        return response()->json([
            'message' => 'Task deleted successfully',
        ]);
    }
}
