<?php

declare(strict_types=1);

namespace App\Relay;

use App\Models\User;

/**
 * The one-time setup screen that creates the first admin. It is open only while the relay has no accounts. Outside
 * local it also needs the setup code from the configuration (RELAY_SETUP_CODE), and it is off while that is empty.
 */
final class FirstRunSetup
{
    public function isOpen(): bool
    {
        if (User::query()->exists()) {
            return false;
        }

        return ! $this->needsCode() || $this->configuredCode() !== '';
    }

    public function needsCode(): bool
    {
        return ! app()->isLocal();
    }

    public function codeMatches(string $code): bool
    {
        $configuredCode = $this->configuredCode();

        return $configuredCode !== '' && hash_equals($configuredCode, $code);
    }

    private function configuredCode(): string
    {
        return config()->string('relay.setup_code');
    }
}
