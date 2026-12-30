<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BusResource;
use App\Models\Bus;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ListBusesController extends Controller
{
    public function __invoke(#[CurrentUser] User $user): AnonymousResourceCollection
    {
        return BusResource::collection(Bus::query()->openTo($user)->orderBy('name')->get());
    }
}
