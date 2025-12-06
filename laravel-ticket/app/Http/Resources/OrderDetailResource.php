<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'ticket_type_id' => $this->ticket_type_id,
            'ticket_code_unique' => $this->ticket_code_unique,
            'is_scanned' => $this->is_scanned,
            'scanned_at' => $this->scanned_at?->toISOString(),
            'scanned_at_formatted' => $this->scanned_at?->translatedFormat('d M Y H:i'),
            'qr_code_url' => route('tickets.qr', $this->ticket_code_unique),
            'ticket_type' => new TicketTypeResource($this->whenLoaded('ticketType')),
            'order' => new OrderResource($this->whenLoaded('order')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
