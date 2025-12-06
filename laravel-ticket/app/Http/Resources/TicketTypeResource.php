<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_id' => $this->event_id,
            'name' => $this->name,
            'price' => (float) $this->price,
            'price_formatted' => 'Rp ' . number_format($this->price, 0, ',', '.'),
            'quota' => $this->quota,
            'available_date' => $this->available_date?->format('Y-m-d'),
            'available_date_formatted' => $this->available_date?->translatedFormat('l, d F Y'),
            'is_available' => $this->quota > 0,
            'event' => new EventResource($this->whenLoaded('event')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
