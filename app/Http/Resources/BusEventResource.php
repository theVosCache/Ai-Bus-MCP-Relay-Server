<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\BusEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BusEvent
 */
final class BusEventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'seq' => $this->seq,
            'bus' => $this->bus->name,
            'id' => $this->item_id,
            'type' => $this->type,
            'writer' => $this->writer,
            'addressed_to' => $this->addressed_to,
            'text' => $this->text,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
