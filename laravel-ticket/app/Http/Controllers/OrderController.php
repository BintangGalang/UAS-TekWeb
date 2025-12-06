<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\TicketType;
use App\Http\Resources\OrderResource;
use App\Http\Resources\OrderDetailResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use SimpleSoftwareIO\SimpleQrCode\Facades\QrCode;

class OrderController extends Controller
{
    /**
     * Checkout - Create new order
     */
    public function checkout(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.ticket_type_id' => 'required|exists:ticket_types,id',
            'items.*.quantity' => 'required|integer|min:1|max:10',
        ]);

        try {
            DB::beginTransaction();

            $user = $request->user();
            $totalAmount = 0;
            $orderDetails = [];

            // Validate quota and calculate total
            foreach ($request->items as $item) {
                $ticketType = TicketType::lockForUpdate()->findOrFail($item['ticket_type_id']);

                if (!$ticketType->hasQuota($item['quantity'])) {
                    throw new \Exception("Kuota tidak mencukupi untuk tiket: {$ticketType->name}");
                }

                $totalAmount += $ticketType->price * $item['quantity'];

                // Prepare order details
                for ($i = 0; $i < $item['quantity']; $i++) {
                    $orderDetails[] = [
                        'ticket_type_id' => $ticketType->id,
                        'ticket_code_unique' => OrderDetail::generateUniqueCode(),
                    ];
                }

                // Reduce quota
                $ticketType->reduceQuota($item['quantity']);
            }

            // Create order
            $order = Order::create([
                'user_id' => $user->id,
                'total_amount' => $totalAmount,
                'status' => Order::STATUS_PENDING,
            ]);

            // Create order details
            foreach ($orderDetails as $detail) {
                $order->orderDetails()->create($detail);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat',
                'order' => new OrderResource($order->load('orderDetails.ticketType.event')),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Upload payment proof
     */
    public function uploadPaymentProof(Request $request, $id)
    {
        $request->validate([
            'payment_proof' => 'required|image|max:2048',
        ]);

        $order = Order::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->firstOrFail();

        if ($order->status !== Order::STATUS_PENDING) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak dalam status pending',
            ], 422);
        }

        $path = $request->file('payment_proof')->store('payment_proofs', 'public');
        
        // Auto approve for demo (in production, admin should verify)
        $order->markAsPaid(\Storage::url($path));

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran berhasil dikonfirmasi',
            'order' => new OrderResource($order->fresh()->load('orderDetails.ticketType.event')),
        ]);
    }

    /**
     * Get user orders
     */
    public function myOrders(Request $request)
    {
        $orders = Order::forUser($request->user()->id)
            ->with('orderDetails.ticketType.event')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return OrderResource::collection($orders);
    }

    /**
     * Get user tickets (paid orders only)
     */
    public function myTickets(Request $request)
    {
        $tickets = OrderDetail::whereHas('order', function ($query) use ($request) {
            $query->where('user_id', $request->user()->id)
                  ->where('status', Order::STATUS_PAID);
        })
        ->with(['ticketType.event', 'order'])
        ->orderBy('created_at', 'desc')
        ->get();

        return OrderDetailResource::collection($tickets);
    }

    /**
     * Get single order
     */
    public function show(Request $request, $id)
    {
        $order = Order::where('user_id', $request->user()->id)
            ->with('orderDetails.ticketType.event')
            ->findOrFail($id);

        return new OrderResource($order);
    }

    /**
     * Generate QR Code for ticket
     */
    public function generateQrCode($ticketCode)
    {
        $ticket = OrderDetail::where('ticket_code_unique', $ticketCode)
            ->whereHas('order', function ($query) {
                $query->where('status', Order::STATUS_PAID);
            })
            ->firstOrFail();

        $qrCode = QrCode::format('png')
            ->size(300)
            ->margin(2)
            ->generate($ticketCode);

        return response($qrCode)
            ->header('Content-Type', 'image/png');
    }

    /**
     * Get ticket details by code
     */
    public function getTicketByCode($ticketCode)
    {
        $ticket = OrderDetail::where('ticket_code_unique', $ticketCode)
            ->with(['ticketType.event', 'order'])
            ->firstOrFail();

        return new OrderDetailResource($ticket);
    }

    // ============ ADMIN METHODS ============

    /**
     * List all orders (Admin)
     */
    public function adminIndex(Request $request)
    {
        $query = Order::with(['user', 'orderDetails.ticketType.event']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $orders = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 20));

        return OrderResource::collection($orders);
    }

    /**
     * Update order status (Admin)
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,paid,cancelled,expired',
        ]);

        $order = Order::findOrFail($id);

        if ($request->status === Order::STATUS_CANCELLED && $order->status !== Order::STATUS_CANCELLED) {
            $order->cancel();
        } else {
            $order->update(['status' => $request->status]);
            
            if ($request->status === Order::STATUS_PAID) {
                $order->update(['paid_at' => now()]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Status pesanan berhasil diupdate',
            'order' => new OrderResource($order->fresh()->load('orderDetails.ticketType.event')),
        ]);
    }
}
