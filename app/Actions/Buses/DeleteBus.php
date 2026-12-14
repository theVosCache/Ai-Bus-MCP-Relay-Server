<?php

declare(strict_types=1);

namespace App\Actions\Buses;

use App\Models\Bus;

/**
 * Deletes a bus with everything on it: its members, events and items go with it (the foreign keys cascade).
 */
final class DeleteBus
{
    public function execute(Bus $bus): void
    {
        $bus->delete();
    }
}
