<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;

final class LoginUserAction
{
    /**
     * Login a user with credentials.
     *
     * @param array $credentials
     */
    public function execute(array $credentials): User
    {
        throw_unless(
            Auth::attempt($credentials),
            AuthenticationException::class,
            'Invalid credentials'
        );

        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
