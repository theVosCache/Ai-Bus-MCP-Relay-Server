<?php

declare(strict_types=1);

namespace App\Actions\Buses;

use App\Models\Bus;
use App\Models\User;

final class RemoveBusMember
{
    public function execute(Bus $bus, User $user): void
    {
        $bus->members()->detach($user->id);
    }
}
