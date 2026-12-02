<?php

namespace App\Http\Controllers;

use App\Models\Carts;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = Order::with('items')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => ['orders' => $orders],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'zip' => 'required|string|max:20',
            'country' => 'required|string|max:255',
            'mobile' => 'required|string|max:30',
            'payment_method' => 'required|string|in:COD,Stripe,cod,stripe',
        ]);

        $order = DB::transaction(function () use ($request, $validated) {
            $cart = Carts::with('items.product')
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->first();

            if (! $cart || $cart->items->isEmpty()) {
                abort(422, 'Your cart is empty.');
            }

            $subTotal = 0;

            foreach ($cart->items as $item) {
                if (! $item->product || $item->product->status !== 'active') {
                    abort(422, 'One or more products are no longer available.');
                }

                if ($item->qty > $item->product->qty) {
                    abort(422, 'One or more products do not have enough stock.');
                }

                $subTotal += (float) $item->price * $item->qty;
            }

            $deliveryCharges = 5.00;
            $order = Order::create([
                'user_id' => $request->user()->id,
                'grand_total' => $subTotal + $deliveryCharges,
                'sub_total' => $subTotal,
                'discount' => 0,
                'delivery_charges' => $deliveryCharges,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['mobile'],
                'mobile' => $validated['mobile'],
                'address' => $validated['address'],
                'city' => $validated['city'],
                'state' => $validated['state'],
                'zip' => $validated['zip'],
                'country' => $validated['country'],
                'status' => 'pending',
                'payment_method' => strtolower($validated['payment_method']) === 'stripe' ? 'stripe' : 'cod',
                'payment_status' => 'unpaid',
            ]);

            foreach ($cart->items as $item) {
                $order->items()->create([
                    'product_id' => $item->product->id,
                    'name' => $item->product->name,
                    'qty' => $item->qty,
                    'total' => (float) $item->price * $item->qty,
                ]);

                $item->product->decrement('qty', $item->qty);
            }

            $cart->items()->delete();

            return $order->load('items');
        });

        return response()->json([
            'status' => true,
            'message' => 'Order placed successfully.',
            'data' => ['order' => $order],
        ], 201);
    }
}
