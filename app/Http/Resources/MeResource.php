<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Bus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
final class MeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'handle' => $this->handle,
            'buses' => Bus::query()->openTo($this->resource)->orderBy('name')->pluck('name')->all(),
        ];
    }
}
