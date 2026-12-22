<?php

declare(strict_types=1);

namespace App\Relay;

/**
 * The error codes of the relay API: the same words as the aibus API, so an aibus server handles both alike.
 */
enum ErrorCode: string
{
    case Invalid = 'invalid';
    case NotStandard = 'not_standard';
    case WrongVersion = 'wrong_version';
    case Refused = 'refused';
    case NotFound = 'not_found';
    case IdTaken = 'id_taken';
    case ClientRefReused = 'client_ref_reused';
    case UpdateNeeded = 'update_needed';
    case RateLimited = 'rate_limited';
    case Unauthenticated = 'unauthenticated';

    public function status(): int
    {
        return match ($this) {
            self::Invalid, self::NotStandard, self::WrongVersion => 422,
            self::Refused => 403,
            self::NotFound => 404,
            self::IdTaken, self::ClientRefReused => 409,
            self::UpdateNeeded => 426,
            self::RateLimited => 429,
            self::Unauthenticated => 401,
        };
    }
}
