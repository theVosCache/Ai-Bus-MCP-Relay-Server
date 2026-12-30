<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Buses\CreateBus;
use App\Actions\Buses\DeleteBus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DestroyBusRequest;
use App\Http\Requests\Admin\StoreBusRequest;
use App\Models\Bus;
use App\Models\User;
use App\Relay\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class BusController extends Controller
{
    /**
     * Every bus on the left; the chosen one (?bus=name, else the first) with its members and delete on the right. The people
     * who are not on it yet are suggested when adding a member.
     */
    public function index(Request $request, Registration $registration): View
    {
        $buses = Bus::query()->withCount('members')->orderBy('name')->get();
        $selected = $buses->firstWhere('name', $request->string('bus')->toString()) ?? $buses->first();
        $selected?->load(['members' => fn ($query) => $query->orderBy('name')]);

        return view('admin.buses', [
            'buses' => $buses,
            'selected' => $selected,
            'registrationIsOpen' => $registration->isOpen(),
            'peopleToAdd' => $selected === null ? [] : User::query()->whereNotIn('id', $selected->members->modelKeys())->orderBy('name')->get(['name', 'handle']),
        ]);
    }

    public function store(StoreBusRequest $request, CreateBus $createBus): RedirectResponse
    {
        $bus = $createBus->execute($request->toData());

        return to_route('admin.buses.index', ['bus' => $bus->name])->with('status', "Created bus {$bus->name}.");
    }

    public function destroy(DestroyBusRequest $request, Bus $bus, DeleteBus $deleteBus): RedirectResponse
    {
        $deleteBus->execute($bus);

        return to_route('admin.buses.index')->with('status', "Deleted bus {$bus->name} and everything on it.");
    }
}
