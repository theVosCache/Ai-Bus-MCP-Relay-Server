<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Relay\PushEvent;
use App\Exceptions\RelayException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListBusEventsRequest;
use App\Http\Requests\Api\StoreBusEventRequest;
use App\Http\Resources\BusEventResource;
use App\Models\Bus;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Pull the events of a bus after a seq, and push one message.
 */
final class BusEventController extends Controller
{
    public function index(ListBusEventsRequest $request, Bus $bus): JsonResponse
    {
        Gate::authorize('view', $bus);

        $events = $bus->events()->with('bus')->where('seq', '>', $request->afterSeq())->orderBy('seq')->limit($request->pageLimit())->get();

        // Asked after reading: a bus that moves in between must not give its new messages to an aibus that skips them.
        $standard = $bus->refresh()->standard;
        if ($request->readsUpTo() < $standard->value) {
            throw RelayException::updateNeeded($standard);
        }

        return BusEventResource::collection($events)
            ->additional(['next_after' => $events->last()->seq ?? $request->afterSeq(), 'standard' => $standard->value])
            ->response();
    }

    public function store(StoreBusEventRequest $request, Bus $bus, #[CurrentUser] User $user, PushEvent $pushEvent): JsonResponse
    {
        Gate::authorize('post', $bus);

        $pushed = $pushEvent->execute($request->toData($bus, $user));

        return (new BusEventResource($pushed->event->load('bus')))
            ->response()
            ->setStatusCode($pushed->created ? 201 : 200);
    }
}
