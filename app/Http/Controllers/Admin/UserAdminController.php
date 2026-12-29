<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Users\MakeAdmin;
use App\Actions\Users\RemoveAdmin;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

final class UserAdminController extends Controller
{
    public function update(User $user, MakeAdmin $makeAdmin): RedirectResponse
    {
        $makeAdmin->execute($user);

        return to_route('admin.users.index')->with('status', "{$user->name} is an admin now.");
    }

    public function destroy(User $user, #[CurrentUser] User $admin, RemoveAdmin $removeAdmin): RedirectResponse
    {
        $removeAdmin->execute($user, $admin);

        return to_route('admin.users.index')->with('status', "{$user->name} is not an admin any more.");
    }
}
