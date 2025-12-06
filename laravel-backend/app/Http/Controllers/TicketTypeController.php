<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\TicketType;
use App\Http\Resources\TicketTypeResource;
use Illuminate\Http\Request;

class TicketTypeController extends Controller
{
    /**
     * List ticket types for an event
     */
    public function index(Request $request, $eventId)
    {
        $event = Event::findOrFail($eventId);
        
        $query = $event->ticketTypes()->available();

        // Filter by date
        if ($request->has('date')) {
            $query->forDate($request->date);
        }

        $ticketTypes = $query->orderBy('price')->get();

        return TicketTypeResource::collection($ticketTypes);
    }

    /**
     * Get single ticket type
     */
    public function show($id)
    {
        $ticketType = TicketType::with('event')->findOrFail($id);

        return new TicketTypeResource($ticketType);
    }

    // ============ ADMIN METHODS ============

    /**
     * Store new ticket type (Admin)
     */
    public function store(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id',
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'quota' => 'required|integer|min:1',
            'available_date' => 'required|date|after_or_equal:today',
        ]);

        $ticketType = TicketType::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Tipe tiket berhasil dibuat',
            'ticket_type' => new TicketTypeResource($ticketType),
        ], 201);
    }

    /**
     * Bulk create ticket types for date range (Admin)
     */
    public function bulkStore(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id',
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'quota' => 'required|integer|min:1',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $startDate = \Carbon\Carbon::parse($request->start_date);
        $endDate = \Carbon\Carbon::parse($request->end_date);
        $created = [];

        while ($startDate <= $endDate) {
            $ticketType = TicketType::create([
                'event_id' => $request->event_id,
                'name' => $request->name,
                'price' => $request->price,
                'quota' => $request->quota,
                'available_date' => $startDate->toDateString(),
            ]);
            $created[] = $ticketType;
            $startDate->addDay();
        }

        return response()->json([
            'success' => true,
            'message' => count($created) . ' tipe tiket berhasil dibuat',
            'ticket_types' => TicketTypeResource::collection(collect($created)),
        ], 201);
    }

    /**
     * Update ticket type (Admin)
     */
    public function update(Request $request, $id)
    {
        $ticketType = TicketType::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'price' => 'sometimes|numeric|min:0',
            'quota' => 'sometimes|integer|min:0',
            'available_date' => 'sometimes|date',
        ]);

        $ticketType->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Tipe tiket berhasil diupdate',
            'ticket_type' => new TicketTypeResource($ticketType->fresh()),
        ]);
    }

    /**
     * Delete ticket type (Admin)
     */
    public function destroy($id)
    {
        $ticketType = TicketType::findOrFail($id);

        // Check if there are any orders with this ticket type
        if ($ticketType->orderDetails()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat menghapus tipe tiket yang sudah memiliki pesanan',
            ], 422);
        }

        $ticketType->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tipe tiket berhasil dihapus',
        ]);
    }

    /**
     * List all ticket types for admin
     */
    public function adminIndex(Request $request)
    {
        $query = TicketType::with('event');

        if ($request->has('event_id')) {
            $query->where('event_id', $request->event_id);
        }

        if ($request->has('date')) {
            $query->forDate($request->date);
        }

        $ticketTypes = $query->orderBy('event_id')
            ->orderBy('available_date')
            ->orderBy('name')
            ->paginate($request->get('per_page', 50));

        return TicketTypeResource::collection($ticketTypes);
    }
}
