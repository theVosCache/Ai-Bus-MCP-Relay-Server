<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MeResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

final class ShowMeController extends Controller
{
    public function __invoke(#[CurrentUser] User $user): MeResource
    {
        return new MeResource($user);
    }
}
