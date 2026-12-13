<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function __invoke(#[CurrentUser] User $user): View
    {
        $buses = $user->buses()->orderBy('name')->get();
        $latest = $buses->mapWithKeys(fn ($bus) => [$bus->id => $bus->events()->latest('seq')->first()]);

        return view('dashboard', ['buses' => $buses, 'latest' => $latest]);
    }
}
