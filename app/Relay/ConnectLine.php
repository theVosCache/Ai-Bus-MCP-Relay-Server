<?php

declare(strict_types=1);

namespace App\Relay;

/**
 * A line a person copies from the relay and pastes into aibus, which fills in the remote settings from it:
 * `aibus-remote:relay:<payload>`, where the payload is base64url without padding (RFC 4648 §5) of a JSON object
 * with string values only. It holds the relay's public base URL, and a token or a bus name. Never the CA file,
 * which is local to the person's machine. A line with a token is a secret: show it once and never log it.
 */
final class ConnectLine
{
    public const string PREFIX = 'aibus-remote:relay:';

    /**
     * The line for a new token: the relay's address and the plaintext token.
     */
    public static function forToken(string $plainTextToken): string
    {
        return self::encode(['url' => self::baseUrl(), 'token' => $plainTextToken]);
    }

    /**
     * The line for a bus: the relay's address and the bus name. It holds nothing secret.
     */
    public static function forBus(string $busName): string
    {
        return self::encode(['url' => self::baseUrl(), 'bus' => $busName]);
    }

    /**
     * The relay's public base URL, without a trailing slash: the address aibus calls the API on.
     */
    public static function baseUrl(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    /**
     * @param  array<string, string>  $fields
     */
    private static function encode(array $fields): string
    {
        $json = json_encode($fields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return self::PREFIX.rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    }
}
