<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BusFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use TheVosCache\McpSuite\Abms\Version;

/**
 * A bus on the relay, shared by its members. last_seq is the seq of its newest event; standard is the version of the
 * message standard its messages are written in.
 *
 * @property int $id
 * @property string $name
 * @property Version $standard
 * @property int $last_seq
 */
#[Fillable(['name', 'standard'])]
class Bus extends Model
{
    /** @use HasFactory<BusFactory> */
    use HasFactory;

    protected $attributes = ['standard' => 1];

    public function getRouteKeyName(): string
    {
        return 'name';
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * @return HasMany<BusEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(BusEvent::class);
    }

    /**
     * @return HasMany<BusItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(BusItem::class);
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->whereKey($user->id)->exists();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['standard' => Version::class, 'last_seq' => 'integer'];
    }
}
