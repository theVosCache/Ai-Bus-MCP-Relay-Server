<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\Tokens\CreateApiToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreTokenRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The person's API tokens, for their aibus servers. A new token is shown once.
 */
final class TokenController extends Controller
{
    public function index(#[CurrentUser] User $user): View
    {
        return view('settings.tokens', ['tokens' => $user->tokens()->latest()->get()]);
    }

    public function store(StoreTokenRequest $request, #[CurrentUser] User $user, CreateApiToken $createApiToken): RedirectResponse
    {
        $token = $createApiToken->execute($request->toData($user));

        return to_route('tokens.index')->with('token', $token->plainTextToken);
    }

    public function destroy(#[CurrentUser] User $user, int $token): RedirectResponse
    {
        $user->tokens()->whereKey($token)->firstOrFail()->delete();

        return to_route('tokens.index')->with('status', 'Token revoked.');
    }
}
