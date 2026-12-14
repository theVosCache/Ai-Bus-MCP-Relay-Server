<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\Users\DeleteAccount;
use App\Actions\Users\ListBrowserSessions;
use App\Actions\Users\LogOutOtherBrowserSessions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\DeleteAccountRequest;
use App\Http\Requests\Settings\LogOutOtherSessionsRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The account page: profile (name, e-mail, handle), browser sessions, and deleting the account.
 */
final class AccountController extends Controller
{
    public function show(Request $request, ListBrowserSessions $listBrowserSessions): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('settings.account', [
            'user' => $user,
            'handleIsInUse' => $user->handleIsInUse(),
            'sessions' => $listBrowserSessions->execute($user, $request->session()->getId()),
        ]);
    }

    public function logOutOtherSessions(LogOutOtherSessionsRequest $request, LogOutOtherBrowserSessions $logOut): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $logOut->execute($user, $request->session()->getId());

        return to_route('account.show')->with('status', 'Signed out of your other browser sessions.');
    }

    public function destroy(DeleteAccountRequest $request, DeleteAccount $deleteAccount): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        Auth::guard('web')->logout();
        $deleteAccount->execute($user);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('status', 'Your account is deleted.');
    }
}
