<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Data\NewUser;
use App\Models\User;

/**
 * Creates an account someone made themselves, with the password they chose. It always gets the user role: whatever
 * the data says, a registered account is never an admin. Their e-mail address is not verified.
 */
final readonly class RegisterUser
{
    public function __construct(private CreateUser $createUser) {}

    public function execute(NewUser $data, string $password): User
    {
        $user = $this->createUser->execute(new NewUser($data->name, $data->email, $data->handle, isAdmin: false), sendPasswordLink: false);
        $user->password = $password;
        $user->is_admin = false;
        $user->email_verified_at = null;
        $user->save();

        return $user;
    }
}
