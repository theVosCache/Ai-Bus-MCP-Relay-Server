<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Bus;
use App\Models\User;

/**
 * Members read and write a bus; admins manage buses.
 */
final class BusPolicy
{
    public function view(User $user, Bus $bus): bool
    {
        return $bus->hasMember($user);
    }

    public function post(User $user, Bus $bus): bool
    {
        return $bus->hasMember($user);
    }

    public function manage(User $user): bool
    {
        return $user->is_admin;
    }
}
