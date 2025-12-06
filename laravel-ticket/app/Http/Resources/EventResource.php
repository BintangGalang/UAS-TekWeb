<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'location' => $this->location,
            'banner_image' => $this->banner_image,
            'slug_seo' => $this->slug_seo,
            'category' => $this->category,
            'rating' => (float) $this->rating,
            'review_count' => $this->review_count,
            'is_active' => $this->is_active,
            'min_price' => $this->min_price,
            'available_dates' => $this->when(
                $request->routeIs('events.show'),
                fn() => $this->getAvailableDates()
            ),
            'ticket_types' => TicketTypeResource::collection(
                $this->whenLoaded('ticketTypes')
            ),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            
            // SEO Meta
            'seo' => [
                'title' => $this->name . ' - TiketLoka',
                'description' => \Str::limit($this->description, 160),
                'keywords' => "{$this->name}, {$this->location}, tiket wisata",
            ],
        ];
    }
}
