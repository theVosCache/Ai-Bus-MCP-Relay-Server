<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * A person on the relay. The handle is the <user> in the agent ids of their AIs (claude@<handle>).
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $handle
 * @property bool $is_admin
 * @property ?Carbon $email_verified_at
 * @property ?string $two_factor_secret
 * @property ?Carbon $two_factor_confirmed_at
 */
#[Fillable(['name', 'email', 'handle', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * @return BelongsToMany<Bus, $this>
     */
    public function buses(): BelongsToMany
    {
        return $this->belongsToMany(Bus::class)->withTimestamps();
    }

    /**
     * Strong authentication: two-factor confirmed with a first code, or at least one passkey. Needed for API tokens
     * and the admin pages.
     */
    public function hasStrongAuthentication(): bool
    {
        return $this->two_factor_confirmed_at !== null || $this->passkeys()->exists();
    }

    /**
     * Whether the account may use what needs strong authentication (API tokens, the admin pages). When the app runs
     * locally (APP_ENV=local) two-factor and passkeys are not required.
     */
    public function meetsStrongAuthenticationRequirement(): bool
    {
        return app()->isLocal() || $this->hasStrongAuthentication();
    }

    /**
     * Whether the handle is used: by a token (aibus posts as <ai>@<handle>) or by a message on a bus. Then it cannot
     * change any more.
     */
    public function handleIsInUse(): bool
    {
        return $this->tokens()->exists() || BusEvent::query()->where('user_id', $this->id)->exists();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
