<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Admin access required.');

        $orders = Order::with([
            'user:id,name,email',
            'items',
        ])->latest()->get();

        return response()->json([
            'status' => true,
            'data' => [
                'orders' => $orders,
                'status_counts' => [
                    'pending' => $orders->where('status', 'pending')->count(),
                    'out_for_delivery' => $orders->where('status', 'out_for_delivery')->count(),
                    'delivered' => $orders->where('status', 'delivered')->count(),
                    'cancelled' => $orders->where('status', 'cancelled')->count(),
                ],
            ],
        ]);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Admin access required.');

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                'pending',
                'out_for_delivery',
                'delivered',
                'cancelled',
            ])],
        ]);

        $order = DB::transaction(function () use ($order, $validated) {
            $lockedOrder = Order::with('items')
                ->lockForUpdate()
                ->findOrFail($order->id);
            $nextStatus = $validated['status'];
            $allowedTransitions = [
                'pending' => ['out_for_delivery', 'cancelled'],
                'out_for_delivery' => ['delivered', 'cancelled'],
                'delivered' => [],
                'cancelled' => [],
            ];

            if ($lockedOrder->status === $nextStatus) {
                return $lockedOrder->load(['user:id,name,email', 'items']);
            }

            abort_unless(
                in_array($nextStatus, $allowedTransitions[$lockedOrder->status] ?? [], true),
                422,
                'This order status transition is not allowed.'
            );

            if ($nextStatus === 'cancelled') {
                if ($lockedOrder->items->contains(fn ($item) => ! $item->product_id)) {
                    abort(422, 'This older order cannot be cancelled automatically.');
                }

                foreach ($lockedOrder->items as $item) {
                    if ($item->product_id) {
                        Product::whereKey($item->product_id)
                            ->lockForUpdate()
                            ->increment('qty', $item->qty);
                    }
                }
            }

            $lockedOrder->update(['status' => $nextStatus]);

            return $lockedOrder->load(['user:id,name,email', 'items']);
        });

        return response()->json([
            'status' => true,
            'message' => 'Order status updated successfully.',
            'data' => ['order' => $order],
        ]);
    }
}
