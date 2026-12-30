<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Buses\SetBusVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateBusVisibilityRequest;
use App\Models\Bus;
use Illuminate\Http\RedirectResponse;

final class BusVisibilityController extends Controller
{
    public function update(UpdateBusVisibilityRequest $request, Bus $bus, SetBusVisibility $setVisibility): RedirectResponse
    {
        $setVisibility->execute($bus, $request->isPublic());

        return to_route('admin.buses.index', ['bus' => $bus->name])->with('status', $bus->is_public
            ? "Bus {$bus->name} is public: everyone with an account can read it and post on it."
            : "Bus {$bus->name} is only for its members.");
    }
}
