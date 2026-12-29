<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Models\User;

/**
 * Makes a person an admin. The admin pages still ask them for two-factor or a passkey first.
 */
final class MakeAdmin
{
    public function execute(User $user): void
    {
        $user->is_admin = true;
        $user->save();
    }
}
