<?php

declare(strict_types=1);

namespace App\Actions\Buses;

use App\Models\Bus;
use App\Models\User;

final class AddBusMember
{
    public function execute(Bus $bus, User $user): void
    {
        $bus->members()->syncWithoutDetaching([$user->id]);
    }
}
