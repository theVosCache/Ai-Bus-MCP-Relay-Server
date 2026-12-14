<?php

declare(strict_types=1);

namespace App\Data;

use Illuminate\Support\Carbon;

/**
 * One place where a person is signed in: a row of the database session store.
 */
final readonly class BrowserSession
{
    public function __construct(
        public string $id,
        public ?string $ipAddress,
        public string $device,
        public Carbon $lastActive,
        public bool $isCurrent,
    ) {}

    /**
     * A short description of a user agent, such as "Firefox on macOS".
     */
    public static function describe(?string $userAgent): string
    {
        if ($userAgent === null || $userAgent === '') {
            return 'Unknown browser';
        }

        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'A browser',
        };

        $system = match (true) {
            str_contains($userAgent, 'iPhone'), str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'Macintosh'), str_contains($userAgent, 'Mac OS X') => 'macOS',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => null,
        };

        return $system === null ? $browser : "{$browser} on {$system}";
    }
}
