<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;

final class CreateTokenAction
{
    /**
     * Create an authentication token for the user.
     */
    public function execute(User $user, string $tokenName = 'auth-token'): string
    {
        return $user->createToken($tokenName)->plainTextToken;
    }
}
