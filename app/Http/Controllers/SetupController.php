<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Users\CreateFirstAdmin;
use App\Http\Requests\Setup\StoreFirstAdminRequest;
use App\Relay\FirstRunSetup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * The one-time setup screen: creates the first admin and signs them in.
 */
final class SetupController extends Controller
{
    public function show(FirstRunSetup $setup): View
    {
        return view('setup.show', ['needsCode' => $setup->needsCode()]);
    }

    public function store(StoreFirstAdminRequest $request, CreateFirstAdmin $createFirstAdmin): RedirectResponse
    {
        $admin = $createFirstAdmin->execute($request->toData(), $request->password());

        abort_if($admin === null, Response::HTTP_NOT_FOUND);

        Auth::login($admin);
        $request->session()->regenerate();

        return to_route('dashboard')->with('status', "Welcome, {$admin->name}. The relay is set up.");
    }
}
