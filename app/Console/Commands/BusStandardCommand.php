<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Buses\MoveBusToVersion2;
use App\Models\Bus;
use Illuminate\Console\Command;

/**
 * Moves a bus to version 2 of the message standard from the command line.
 */
class BusStandardCommand extends Command
{
    protected $signature = 'relay:bus-standard {bus : The name of the bus} {standard : The version to move it to: 2} {--force : Do not ask}';

    protected $description = 'Move a bus to version 2 of the message standard (not back)';

    public function handle(MoveBusToVersion2 $moveBus): int
    {
        $name = (string) $this->argument('bus');
        $bus = Bus::query()->where('name', $name)->first();

        if ($bus === null) {
            $this->error("There is no bus '{$name}'.");

            return self::FAILURE;
        }
        if ($this->argument('standard') !== '2') {
            $this->error('A bus only goes to version 2, and not back.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm("Everyone on {$name} needs aibus 0.6.0 or newer, and the bus cannot go back to version 1. Move it?")) {
            return self::FAILURE;
        }

        $moved = $moveBus->execute($bus);
        $this->info($moved ? "Bus {$name} is on version 2 of the message standard." : "Bus {$name} was on version 2 already.");

        return self::SUCCESS;
    }
}
