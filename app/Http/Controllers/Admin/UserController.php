<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Users\CreateUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Models\User;
use App\Relay\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Admins add people; each gets an e-mail with a link to set a password.
 */
final class UserController extends Controller
{
    public function index(Registration $registration): View
    {
        return view('admin.users', [
            'users' => User::query()->orderBy('name')->get(),
            'registrationIsOpen' => $registration->isOpen(),
        ]);
    }

    public function store(StoreUserRequest $request, CreateUser $createUser): RedirectResponse
    {
        $user = $createUser->execute($request->toData());

        return to_route('admin.users.index')->with('status', "Added {$user->name}; they got a link to set a password.");
    }
}
