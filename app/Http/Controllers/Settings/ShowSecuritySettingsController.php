<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
            'passwordRecentlyConfirmed' => time() - $confirmedAt < (int) config('auth.password_timeout', 10800),
        ]);
    }
}
