<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Data\NewUser;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Adds a person. They get no password from us: a random one is set and they choose their own through a reset link.
 */
final class CreateUser
{
    public function execute(NewUser $data, bool $sendPasswordLink = true): User
    {
        $user = new User;
        $user->name = $data->name;
        $user->email = $data->email;
        $user->handle = $data->handle;
        $user->password = Str::password(48);
        $user->is_admin = $data->isAdmin;
        $user->email_verified_at = now();
        $user->save();

        if ($sendPasswordLink) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return $user;
    }
}
