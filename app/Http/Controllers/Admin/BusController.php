<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Buses\CreateBus;
use App\Actions\Buses\DeleteBus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DestroyBusRequest;
use App\Http\Requests\Admin\StoreBusRequest;
use App\Models\Bus;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class BusController extends Controller
{
    public function index(): View
    {
        return view('admin.buses', ['buses' => Bus::query()->with('members')->orderBy('name')->get()]);
    }

    public function store(StoreBusRequest $request, CreateBus $createBus): RedirectResponse
    {
        $bus = $createBus->execute($request->toData());

        return to_route('admin.buses.index')->with('status', "Created bus {$bus->name}.");
    }

    public function destroy(DestroyBusRequest $request, Bus $bus, DeleteBus $deleteBus): RedirectResponse
    {
        $deleteBus->execute($bus);

        return to_route('admin.buses.index')->with('status', "Deleted bus {$bus->name} and everything on it.");
    }
}
