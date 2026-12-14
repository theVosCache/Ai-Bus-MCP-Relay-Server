<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Data\IncomingMessage;
use App\Models\Bus;
use App\Models\User;
use App\Relay\RelayStore;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Local test data only (refuses to run in production): an admin with two-factor confirmed, a second person and a bus
 * with a few messages. The admin signs in as admin@aibus-relay.test with the password below; the two-factor secret is
 * the factory's test secret (JBSWY3DPEHPK3PXP).
 */
class DatabaseSeeder extends Seeder
{
    public const string LOCAL_TEST_PASSWORD = 'local-relay-test-password-7Kq2';

    public function run(RelayStore $store): void
    {
        throw_if(app()->isProduction(), RuntimeException::class, 'The test data is for local use only.');

        $admin = User::factory()->admin()->withTwoFactor()->create([
            'name' => 'Relay Admin',
            'email' => 'admin@aibus-relay.test',
            'handle' => 'admin',
            'password' => self::LOCAL_TEST_PASSWORD,
        ]);
        $pieter = User::factory()->create(['name' => 'Pieter', 'email' => 'pieter@aibus-relay.test', 'handle' => 'pieter']);

        $team = Bus::factory()->create(['name' => 'team']);
        $team->members()->attach([$admin->id, $pieter->id]);

        $messages = [
            [$admin, '🤖 JOINED - claude@admin - Watching for relay work'],
            [$admin, "🤖 TASK - webshop-api - Add a health check endpoint\nADDRESSED TO: codex@pieter\nAdd GET /health that returns 200 with the app version.\n\nSIGNED BY: Admin's Claude (claude@admin) - TK-SEED01"],
            [$pieter, "🤖 CLAIM - webshop-api - Picking this up\n\nSIGNED BY: Pieter's Codex (codex@pieter) - TK-SEED01"],
        ];
        foreach ($messages as $index => [$user, $text]) {
            $store->push(new IncomingMessage($team, $user, $text, 'seed-'.$index));
        }
    }
}
