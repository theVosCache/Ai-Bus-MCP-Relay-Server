<?php

declare(strict_types=1);

namespace App\Relay;

use App\Models\User;

/**
 * Whether people can make an account themselves. It is on unless the configuration turns it off
 * (RELAY_REGISTRATION=false), and only once the relay has an account: until then the first account comes from the
 * setup screen, so the first person to arrive cannot shut that screen without being an admin.
 */
final class Registration
{
    public function isOpen(): bool
    {
        return (bool) config('relay.registration') && User::query()->exists();
    }
}
