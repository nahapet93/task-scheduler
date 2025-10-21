<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;

final class LogoutUserAction
{
    /**
     * Logout the user by deleting their current access token.
     */
    public function execute(User $user): void
    {
        $user->currentAccessToken()->delete();
    }
}
