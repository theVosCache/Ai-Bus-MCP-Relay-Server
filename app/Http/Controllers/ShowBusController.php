<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Bus;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The page of a bus; the threads themselves are the BusTimeline Livewire component, which polls for new messages.
 */
final class ShowBusController extends Controller
{
    public function __invoke(Bus $bus): View
    {
        Gate::authorize('view', $bus);

        return view('buses.show', ['bus' => $bus]);
    }
}
