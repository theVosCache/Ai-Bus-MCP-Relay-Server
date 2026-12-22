<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The current state of a thread on a relay bus (an opening message and its replies).
 *
 * @property int $id
 * @property int $bus_id
 * @property string $item_id
 * @property string $type
 * @property string $state
 * @property string $poster
 * @property ?string $addressed_to
 * @property ?string $holder
 * @property ?int $reviewers how many reviewers a PR asks for, on version 2
 * @property ?list<string> $places who holds a review place
 * @property ?string $project
 * @property string $tldr
 * @property int $depth
 * @property int $last_seq
 * @property ?Carbon $finished_at
 */
class BusItem extends Model
{
    protected $guarded = ['id'];

    /**
     * @return BelongsTo<Bus, $this>
     */
    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['reviewers' => 'integer', 'places' => 'array', 'depth' => 'integer', 'last_seq' => 'integer', 'finished_at' => 'datetime'];
    }
}
