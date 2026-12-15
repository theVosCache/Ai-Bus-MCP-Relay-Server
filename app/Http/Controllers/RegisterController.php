<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Users\RegisterUser;
use App\Http\Requests\Registration\StoreRegistrationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Lets someone make an account themselves, with the user role, and signs them in.
 */
final class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register');
    }

    public function store(StoreRegistrationRequest $request, RegisterUser $registerUser): RedirectResponse
    {
        $user = $registerUser->execute($request->toData(), $request->password());

        Auth::login($user);
        $request->session()->regenerate();

        return to_route('dashboard')->with('status', "Welcome, {$user->name}. Ask a relay admin to add you to a bus.");
    }
}
