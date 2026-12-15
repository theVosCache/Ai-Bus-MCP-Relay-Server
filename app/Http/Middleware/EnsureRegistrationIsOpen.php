<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Relay\Registration;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The registration screen does not exist while registration is turned off, or before the first admin exists.
 */
final readonly class EnsureRegistrationIsOpen
{
    public function __construct(private Registration $registration) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->registration->isOpen(), Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
