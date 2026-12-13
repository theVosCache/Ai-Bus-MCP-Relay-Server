<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::define('admin', fn (User $user): bool => $user->is_admin);

        RateLimiter::for('relay-api', fn (Request $request) => Limit::perMinute((int) config('relay.api_per_minute'))
            ->by((string) ($request->user()?->currentAccessToken()?->getKey() ?? $request->ip())));
    }
}
