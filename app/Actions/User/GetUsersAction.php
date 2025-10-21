<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final class GetUsersAction
{
    /**
     * Get all non-admin users ordered by name.
     *
     * @return Collection<int, User>
     */
    public function execute(): Collection
    {
        return User::query()
            ->where('is_admin', false)
            ->orderBy('name')
            ->get();
    }
}
