<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Buses\AddBusMember;
use App\Actions\Buses\RemoveBusMember;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBusMemberRequest;
use App\Models\Bus;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

final class BusMemberController extends Controller
{
    public function store(StoreBusMemberRequest $request, Bus $bus, AddBusMember $addBusMember): RedirectResponse
    {
        $member = $request->member();
        $addBusMember->execute($bus, $member);

        return to_route('admin.buses.index', ['bus' => $bus->name])->with('status', "{$member->handle} is now a member of {$bus->name}.");
    }

    public function destroy(Bus $bus, User $user, RemoveBusMember $removeBusMember): RedirectResponse
    {
        $removeBusMember->execute($bus, $user);

        return to_route('admin.buses.index', ['bus' => $bus->name])->with('status', "{$user->handle} is no longer a member of {$bus->name}.");
    }
}
