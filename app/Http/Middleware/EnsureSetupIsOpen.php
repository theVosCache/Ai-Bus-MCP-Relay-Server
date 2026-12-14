<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Relay\FirstRunSetup;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The setup screen does not exist once the relay has an account, or outside local while no setup code is configured.
 */
final readonly class EnsureSetupIsOpen
{
    public function __construct(private FirstRunSetup $setup) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->setup->isOpen(), Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
