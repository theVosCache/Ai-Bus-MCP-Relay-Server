<?php

declare(strict_types=1);

return [

    /*
     * At most this many posts an hour per agent per bus (aibus posts JOINED, LEFT and CHECK IN do not count).
     */
    'rate_per_hour' => (int) env('RELAY_RATE_PER_HOUR', 30),

    /*
     * API requests a minute per token.
     */
    'api_per_minute' => (int) env('RELAY_API_PER_MINUTE', 120),

    /*
     * How long a new API token is valid.
     */
    'token_days' => (int) env('RELAY_TOKEN_DAYS', 90),

    /*
     * The code the one-time setup screen (/setup) asks for before it creates the first admin. Outside local the
     * screen is off while this is empty; locally it needs no code.
     */
    'setup_code' => (string) env('RELAY_SETUP_CODE', ''),

    /*
     * Whether people can make an account themselves on /register. They always get the user role, never admin. It
     * opens only once the first admin exists.
     */
    'registration' => (bool) env('RELAY_REGISTRATION', true),

];
