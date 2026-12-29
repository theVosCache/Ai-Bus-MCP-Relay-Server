<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laravel\Fortify\Fortify;

/**
 * The security settings: password, two-factor authentication and passkeys.
 */
class ShowSecuritySettingsController extends Controller
{
    public function __invoke(Request $request, #[CurrentUser] User $user): View
    {
        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);

        return view('settings.security', [
            'user' => $user,
            'passkeys' => $user->passkeys()->latest()->get(),
            'twoFactorSetupKey' => $this->twoFactorSetupKey($user),
            'passwordRecentlyConfirmed' => time() - $confirmedAt < (int) config('auth.password_timeout', 10800),
        ]);
    }

    /**
     * The secret in the QR code, to type or paste into an app that cannot scan it. Like the QR code, only while two-factor
     * waits for its first code.
     */
    private function twoFactorSetupKey(User $user): ?string
    {
        if ($user->two_factor_secret === null || $user->two_factor_confirmed_at !== null) {
            return null;
        }

        return Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
    }
}
