<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Data\BrowserSession;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * The places where a person is signed in, newest first, from the database session store.
 */
final class ListBrowserSessions
{
    /**
     * @return list<BrowserSession>
     */
    public function execute(User $user, string $currentSessionId): array
    {
        return array_values(DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn (object $row): BrowserSession => new BrowserSession(
                id: (string) $row->id,
                ipAddress: $row->ip_address,
                device: BrowserSession::describe($row->user_agent),
                lastActive: Date::createFromTimestamp((int) $row->last_activity),
                isCurrent: $row->id === $currentSessionId,
            ))
            ->all());
    }
}
