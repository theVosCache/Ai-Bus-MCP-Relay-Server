<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages that need two-factor authentication or a passkey on the account (tokens, admin), except when the app runs
 * locally.
 */
final class EnsureStrongAuthentication
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->meetsStrongAuthenticationRequirement()) {
            return to_route('security.show')->with('status', 'Set up two-factor authentication or a passkey first.');
        }

        return $next($request);
    }
}
