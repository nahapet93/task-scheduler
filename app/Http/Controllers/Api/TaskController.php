<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Task\CreateTaskAction;
use App\Actions\Task\DeleteTaskAction;
use App\Actions\Task\GetFilteredTasksAction;
use App\Actions\Task\UpdateTaskAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class TaskController extends Controller
{
    /**
     * Display a listing of tasks with filtering and searching.
     */
    public function index(Request $request, GetFilteredTasksAction $action): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $filters = [
            'status' => $request->filled('status') ? $request->input('status') : null,
            'assigned_to' => $request->filled('assigned_to') ? $request->input('assigned_to') : null,
            'due_date' => $request->filled('due_date') ? $request->input('due_date') : null,
            'search' => $request->filled('search') ? $request->input('search') : null,
            'sort_by' => $request->input('sort_by', 'created_at'),
            'sort_order' => $request->input('sort_order', 'desc'),
            'per_page' => $request->input('per_page', 15),
        ];

        $filters = array_filter($filters, fn (mixed $value): bool => $value !== null);

        $tasks = $action->execute($user, $filters);

        return TaskResource::collection($tasks);
    }

    /**
     * Store a newly created task.
     */
    public function store(StoreTaskRequest $request, CreateTaskAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $task = $action->execute($request->validated(), $user->id);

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
    public function update(UpdateTaskRequest $request, Task $task, UpdateTaskAction $action): JsonResponse
    {
        $task = $action->execute($task, $request->validated());

        return response()->json([
            'task' => new TaskResource($task),
            'message' => 'Task updated successfully',
        ]);
    }

    /**
     * Remove the specified task.
     */
    public function destroy(Request $request, Task $task, DeleteTaskAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->is_admin, 403, 'Unauthorized');

        $action->execute($task);

        return response()->json([
            'message' => 'Task deleted successfully',
        ]);
    }
}
