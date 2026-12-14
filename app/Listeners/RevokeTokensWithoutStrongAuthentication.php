<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Passkeys\Events\PasskeyDeleted;

/**
 * API tokens need strong authentication on the account. When the account loses it (two-factor turned off with no
 * passkey left, or the last passkey removed with two-factor off), its tokens are revoked. Not when the app runs
 * locally, where strong authentication is not required.
 */
final class RevokeTokensWithoutStrongAuthentication
{
    public function handle(TwoFactorAuthenticationDisabled|PasskeyDeleted $event): void
    {
        $user = $event->user;

        if ($user instanceof User && ! $user->fresh()?->meetsStrongAuthenticationRequirement()) {
            $user->tokens()->delete();
        }
    }
}
