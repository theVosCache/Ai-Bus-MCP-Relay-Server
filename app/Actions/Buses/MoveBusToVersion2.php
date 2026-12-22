<?php

declare(strict_types=1);

namespace App\Actions\Buses;

use App\Models\Bus;
use App\Relay\RelayStore;
use Illuminate\Support\Facades\DB;
use TheVosCache\McpSuite\Abms\Version;

/**
 * Puts a bus on version 2 of the message standard, for good. Its open threads go on: a PR from version 1 asks for one
 * reviewer, and whoever reviewed it already keeps a place. An aibus that cannot read version 2 is told to update.
 */
final readonly class MoveBusToVersion2
{
    public function __construct(private RelayStore $store) {}

    /**
     * @return bool false when the bus was on version 2 already
     */
    public function execute(Bus $bus): bool
    {
        return DB::transaction(function () use ($bus): bool {
            $locked = Bus::query()->whereKey($bus->id)->lockForUpdate()->firstOrFail();
            if ($locked->standard !== Version::V1) {
                return false;
            }

            $locked->standard = Version::V2;
            $locked->save();
            $this->store->refreshOpenItems($locked);

            return true;
        });
    }
}
