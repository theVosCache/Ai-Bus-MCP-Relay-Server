<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Data\NewUser;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Creates the first admin from the setup screen, with the password they chose. A lock makes sure two requests at the
 * same moment cannot both create one: inside it, nothing happens once an account exists (null is returned).
 */
final readonly class CreateFirstAdmin
{
    public function __construct(private CreateUser $createUser) {}

    public function execute(NewUser $data, string $password): ?User
    {
        return Cache::lock('relay:first-run-setup', 10)->block(5, function () use ($data, $password): ?User {
            if (User::query()->exists()) {
                return null;
            }

            $user = $this->createUser->execute($data, sendPasswordLink: false);
            $user->password = $password;
            $user->is_admin = true;
            $user->save();

            return $user;
        });
    }
}
