<?php

declare(strict_types=1);

use App\Exceptions\RelayException;
use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsureRegistrationIsOpen;
use App\Http\Middleware\EnsureSetupIsOpen;
use App\Http\Middleware\EnsureStrongAuthentication;
use App\Relay\ErrorCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
            'strong-auth' => EnsureStrongAuthentication::class,
            'setup-open' => EnsureSetupIsOpen::class,
            'registration-open' => EnsureRegistrationIsOpen::class,
        ]);
        $middleware->web(append: [AddSecurityHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // An aibus that needs an update asks again every few seconds: nothing to look into.
        $exceptions->dontReportWhen(fn (Throwable $exception): bool => $exception instanceof RelayException && $exception->errorCode === ErrorCode::UpdateNeeded);

        // The API answers every error as {"code", "message", "problems"}, with the same codes as the aibus API.
        $api = fn (Request $request): bool => $request->is('api/*');
        $exceptions->render(fn (AuthenticationException $exception, Request $request) => $api($request)
            ? RelayException::response(ErrorCode::Unauthenticated, 'A valid API token is needed.') : null);
        $exceptions->render(fn (MissingAbilityException|AuthorizationException|AccessDeniedHttpException $exception, Request $request) => $api($request)
            ? RelayException::response(ErrorCode::Refused, 'This token may not do that, or you are not a member of this bus.') : null);
        $exceptions->render(fn (ModelNotFoundException|NotFoundHttpException $exception, Request $request) => $api($request)
            ? RelayException::response(ErrorCode::NotFound, 'Not found.') : null);
        $exceptions->render(fn (ThrottleRequestsException $exception, Request $request) => $api($request)
            ? RelayException::response(ErrorCode::RateLimited, 'Too many requests; slow down.') : null);
        $exceptions->render(fn (ValidationException $exception, Request $request) => $api($request)
            ? RelayException::response(ErrorCode::Invalid, $exception->getMessage(), array_values(array_merge(...array_values($exception->errors())))) : null);
    })->create();
