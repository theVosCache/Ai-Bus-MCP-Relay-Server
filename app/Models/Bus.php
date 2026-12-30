<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BusFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use TheVosCache\McpSuite\Abms\Version;

/**
 * A bus on the relay, shared by its members, or by everyone with an account when it is public. last_seq is the seq of its
 * newest event; standard is the version of the message standard its messages are written in.
 *
 * @property int $id
 * @property string $name
 * @property Version $standard
 * @property bool $is_public
 * @property int $last_seq
 */
#[Fillable(['name', 'standard', 'is_public'])]
class Bus extends Model
{
    /** @use HasFactory<BusFactory> */
    use HasFactory;

    protected $attributes = ['standard' => 1, 'is_public' => false];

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
     * Whether this person may read the bus and post on it.
     */
    public function isOpenTo(User $user): bool
    {
        return $this->is_public || $this->hasMember($user);
    }

    /**
     * The buses this person may read and post on: the public ones and those they are a member of.
     *
     * @param  Builder<Bus>  $query
     */
    #[Scope]
    protected function openTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $query) => $query->where('is_public', true)->orWhereHas('members', fn (Builder $members) => $members->whereKey($user->id)));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['standard' => Version::class, 'is_public' => 'boolean', 'last_seq' => 'integer'];
    }
}
