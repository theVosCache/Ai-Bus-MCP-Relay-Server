<?php

declare(strict_types=1);

namespace App\Actions\Buses;

use App\Data\NewBus;
use App\Models\Bus;

final class CreateBus
{
    public function execute(NewBus $data): Bus
    {
        return Bus::query()->create(['name' => $data->name, 'standard' => $data->standard, 'is_public' => $data->isPublic]);
    }
}
