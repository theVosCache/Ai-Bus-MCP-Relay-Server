<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One message on a relay bus, in the relay's order (seq). Never changed once stored.
 *
 * @property int $id
 * @property int $bus_id
 * @property int $seq
 * @property ?string $item_id
 * @property string $type
 * @property string $writer
 * @property ?string $addressed_to
 * @property string $text
 * @property int $user_id
 * @property string $client_ref
 * @property Carbon $created_at
 * @property-read Bus $bus
 */
class BusEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    /**
     * @return BelongsTo<Bus, $this>
     */
    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['seq' => 'integer', 'created_at' => 'datetime'];
    }
}
