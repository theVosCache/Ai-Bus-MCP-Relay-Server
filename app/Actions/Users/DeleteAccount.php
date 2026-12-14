<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Models\BusEvent;
use App\Models\BusItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a person's account. Every thread they opened goes with it, the replies of others included; their other
 * messages (replies in threads of others, JOINED, LEFT) go with the account itself. Their tokens, passkeys, bus
 * memberships and sessions are removed too.
 */
final class DeleteAccount
{
    public function execute(User $user): void
    {
        DB::transaction(function () use ($user): void {
            foreach ($this->threadsOpenedBy($user) as [$busId, $itemId]) {
                BusEvent::query()->where('bus_id', $busId)->where('item_id', $itemId)->delete();
                BusItem::query()->where('bus_id', $busId)->where('item_id', $itemId)->delete();
            }

            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });
    }

    /**
     * The threads whose opening message (the first message of the thread) this person wrote.
     *
     * @return list<array{0: int, 1: string}>
     */
    private function threadsOpenedBy(User $user): array
    {
        $threads = BusEvent::query()
            ->where('user_id', $user->id)
            ->whereNotNull('item_id')
            ->distinct()
            ->get(['bus_id', 'item_id']);

        $opened = [];
        foreach ($threads as $thread) {
            $opening = BusEvent::query()
                ->where('bus_id', $thread->bus_id)
                ->where('item_id', $thread->item_id)
                ->orderBy('seq')
                ->first(['user_id']);

            if ($opening?->user_id === $user->id) {
                $opened[] = [$thread->bus_id, (string) $thread->item_id];
            }
        }

        return $opened;
    }
}
