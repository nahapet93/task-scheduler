<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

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
    public function index(): AnonymousResourceCollection
    {
        $users = User::query()
            ->where('is_admin', false)
            ->orderBy('name')
            ->get();

        return UserResource::collection($users);
    }

    /**
     * Display the specified user with their tasks.
     */
    public function show(User $user): JsonResponse
    {
        $user->load(['assignedTasks', 'availability']);

        return response()->json([
            'user' => new UserResource($user),
            'assigned_tasks_count' => $user->assignedTasks->count(),
        ]);
    }
}
