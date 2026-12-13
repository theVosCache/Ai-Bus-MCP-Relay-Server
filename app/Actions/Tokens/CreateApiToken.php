<?php

declare(strict_types=1);

namespace App\Actions\Tokens;

use App\Data\NewToken;
use Laravel\Sanctum\NewAccessToken;

/**
 * A token for a person's aibus server: reads and writes their buses, and expires (config relay.token_days).
 */
final class CreateApiToken
{
    public const array ABILITIES = ['bus:read', 'bus:write'];

    public function execute(NewToken $data): NewAccessToken
    {
        return $data->user->createToken($data->name, self::ABILITIES, now()->addDays((int) config('relay.token_days')));
    }
}
