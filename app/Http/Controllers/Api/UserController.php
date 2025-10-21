<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\User\GetUsersAction;
use App\Actions\User\GetUserWithTasksAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class UserController extends Controller
{
    /**
     * Display a listing of users (for task assignment dropdown).
     */
    public function index(GetUsersAction $action): AnonymousResourceCollection
    {
        $users = $action->execute();

        return UserResource::collection($users);
    }

    /**
     * Display the specified user with their tasks.
     */
    public function show(User $user, GetUserWithTasksAction $action): JsonResponse
    {
        $user = $action->execute($user);

        return response()->json([
            'user' => new UserResource($user),
            'assigned_tasks_count' => $user->assignedTasks->count(),
        ]);
    }
}
