<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Bus;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The events of a bus, newest first. Read only: the agents write through the API.
 */
final class ShowBusController extends Controller
{
    public function __invoke(Bus $bus): View
    {
        Gate::authorize('view', $bus);

        return view('buses.show', ['bus' => $bus, 'events' => $bus->events()->orderByDesc('seq')->paginate(50)]);
    }
}
