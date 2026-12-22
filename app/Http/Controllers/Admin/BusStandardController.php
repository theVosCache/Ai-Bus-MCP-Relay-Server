<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Buses\MoveBusToVersion2;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MoveBusRequest;
use App\Models\Bus;
use Illuminate\Http\RedirectResponse;

final class BusStandardController extends Controller
{
    public function update(MoveBusRequest $request, Bus $bus, MoveBusToVersion2 $moveBus): RedirectResponse
    {
        $moveBus->execute($bus);

        return to_route('admin.buses.index', ['bus' => $bus->name])->with('status', "Bus {$bus->name} is on version 2 of the message standard.");
    }
}
