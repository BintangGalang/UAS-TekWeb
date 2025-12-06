<?php

namespace App\Http\Controllers;

use App\Models\OrderDetail;
use App\Http\Resources\OrderDetailResource;
use Illuminate\Http\Request;

class ScannerController extends Controller
{
    /**
     * Scan and validate ticket
     */
    public function scan(Request $request)
    {
        $request->validate([
            'ticket_code' => 'required|string',
        ]);

        $ticket = OrderDetail::where('ticket_code_unique', $request->ticket_code)
            ->with(['ticketType.event', 'order.user'])
            ->first();

        if (!$ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Tiket tidak ditemukan',
                'status' => 'not_found',
            ], 404);
        }

        // Check if order is paid
        if (!$ticket->order->isPaid()) {
            return response()->json([
                'success' => false,
                'message' => 'Tiket belum dibayar',
                'status' => 'unpaid',
                'ticket' => new OrderDetailResource($ticket),
            ], 422);
        }

        // Check if already scanned
        if ($ticket->is_scanned) {
            return response()->json([
                'success' => false,
                'message' => 'Tiket sudah pernah di-scan pada ' . $ticket->scanned_at->format('d M Y H:i'),
                'status' => 'already_scanned',
                'ticket' => new OrderDetailResource($ticket),
            ], 422);
        }

        // Check if ticket date matches today
        $ticketDate = $ticket->ticketType->available_date->format('Y-m-d');
        $today = now()->format('Y-m-d');

        if ($ticketDate !== $today) {
            return response()->json([
                'success' => false,
                'message' => 'Tiket berlaku untuk tanggal ' . $ticket->ticketType->available_date->format('d M Y'),
                'status' => 'wrong_date',
                'ticket' => new OrderDetailResource($ticket),
            ], 422);
        }

        // Mark as scanned
        $ticket->update([
            'is_scanned' => true,
            'scanned_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tiket berhasil divalidasi! Selamat datang.',
            'status' => 'valid',
            'ticket' => new OrderDetailResource($ticket->fresh()->load(['ticketType.event', 'order.user'])),
        ]);
    }

    /**
     * Validate ticket without scanning (check only)
     */
    public function validate(Request $request, $ticketCode)
    {
        $ticket = OrderDetail::where('ticket_code_unique', $ticketCode)
            ->with(['ticketType.event', 'order.user'])
            ->first();

        if (!$ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Tiket tidak ditemukan',
                'status' => 'not_found',
            ], 404);
        }

        $status = 'valid';
        $message = 'Tiket valid';

        if (!$ticket->order->isPaid()) {
            $status = 'unpaid';
            $message = 'Tiket belum dibayar';
        } elseif ($ticket->is_scanned) {
            $status = 'already_scanned';
            $message = 'Tiket sudah digunakan';
        }

        return response()->json([
            'success' => $status === 'valid',
            'message' => $message,
            'status' => $status,
            'ticket' => new OrderDetailResource($ticket),
        ]);
    }

    /**
     * Get scan history (Admin)
     */
    public function history(Request $request)
    {
        $query = OrderDetail::where('is_scanned', true)
            ->with(['ticketType.event', 'order.user']);

        if ($request->has('date')) {
            $query->whereDate('scanned_at', $request->date);
        }

        if ($request->has('event_id')) {
            $query->whereHas('ticketType', function ($q) use ($request) {
                $q->where('event_id', $request->event_id);
            });
        }

        $tickets = $query->orderBy('scanned_at', 'desc')
            ->paginate($request->get('per_page', 50));

        return OrderDetailResource::collection($tickets);
    }

    /**
     * Get scan statistics (Admin)
     */
    public function statistics(Request $request)
    {
        $date = $request->get('date', now()->format('Y-m-d'));

        $stats = [
            'total_scanned_today' => OrderDetail::where('is_scanned', true)
                ->whereDate('scanned_at', $date)
                ->count(),
            'total_valid_tickets_today' => OrderDetail::whereHas('ticketType', function ($q) use ($date) {
                $q->where('available_date', $date);
            })
            ->whereHas('order', function ($q) {
                $q->where('status', 'paid');
            })
            ->count(),
            'total_unscanned_today' => OrderDetail::whereHas('ticketType', function ($q) use ($date) {
                $q->where('available_date', $date);
            })
            ->whereHas('order', function ($q) {
                $q->where('status', 'paid');
            })
            ->where('is_scanned', false)
            ->count(),
        ];

        // Per event stats
        $perEvent = OrderDetail::whereHas('ticketType', function ($q) use ($date) {
            $q->where('available_date', $date);
        })
        ->whereHas('order', function ($q) {
            $q->where('status', 'paid');
        })
        ->with('ticketType.event')
        ->get()
        ->groupBy('ticketType.event.name')
        ->map(function ($tickets, $eventName) {
            return [
                'event' => $eventName,
                'total' => $tickets->count(),
                'scanned' => $tickets->where('is_scanned', true)->count(),
                'unscanned' => $tickets->where('is_scanned', false)->count(),
            ];
        })
        ->values();

        $stats['per_event'] = $perEvent;

        return response()->json([
            'success' => true,
            'date' => $date,
            'statistics' => $stats,
        ]);
    }
}
