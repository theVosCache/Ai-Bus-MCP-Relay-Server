<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Makes an admin a normal user again. Never the one who does it, so there is always an admin left. Their account, tokens
 * and buses stay.
 */
final class RemoveAdmin
{
    /**
     * @throws AuthorizationException when it is the admin themselves, or they are not an admin any more
     */
    public function execute(User $user, User $by): void
    {
        DB::transaction(function () use ($user, $by): void {
            // Locked and read again: two admins who do this to each other at the same moment would leave none.
            $admins = User::query()->where('is_admin', true)->orderBy('id')->lockForUpdate()->get();

            throw_if($user->is($by) || ! $admins->contains($by), AuthorizationException::class);

            $user->is_admin = false;
            $user->save();
        });
    }
}
