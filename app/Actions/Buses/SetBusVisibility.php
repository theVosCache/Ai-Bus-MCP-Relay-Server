<?php

declare(strict_types=1);

namespace App\Actions\Buses;

use App\Models\Bus;

/**
 * Opens a bus to everyone with an account, or keeps it for its members. The members stay as they are either way.
 */
final class SetBusVisibility
{
    public function execute(Bus $bus, bool $isPublic): void
    {
        $bus->is_public = $isPublic;
        $bus->save();
    }
}
