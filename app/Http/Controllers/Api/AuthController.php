<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Auth\CreateTokenAction;
use App\Actions\Auth\LoginUserAction;
use App\Actions\Auth\LogoutUserAction;
use App\Actions\Auth\RegisterUserAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AuthController extends Controller
{
    /**
     * Register a new user.
     */
    public function register(
        RegisterRequest $request,
        RegisterUserAction $registerAction,
        CreateTokenAction $createTokenAction
    ): JsonResponse {
        $validated = $request->validated();

        $user = $registerAction->execute([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_admin' => false,
        ]);

        $token = $createTokenAction->execute($user);

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
            'message' => 'Registration successful',
        ], 201);
    }

    /**
     * Login a user.
     */
    public function login(
        LoginRequest $request,
        LoginUserAction $loginAction,
        CreateTokenAction $createTokenAction
    ): JsonResponse {
        $user = $loginAction->execute($request->only('email', 'password'));
        $token = $createTokenAction->execute($user);

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
            'message' => 'Login successful',
        ]);
    }

    /**
     * Logout the authenticated user.
     */
    public function logout(Request $request, LogoutUserAction $logoutAction): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $logoutAction->execute($user);

        return response()->json([
            'message' => 'Logout successful',
        ]);
    }

    /**
     * Get the authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()),
        ]);
    }
}
