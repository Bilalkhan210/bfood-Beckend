<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Carts;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class cartController extends Controller
{
    public function addtocart(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'qty' => 'sometimes|required|integer|min:1',
        ]);

        [$cart, $created] = DB::transaction(function () use ($request, $validated) {
            $product = Product::where('status', 'active')
                ->lockForUpdate()
                ->find($validated['product_id']);

            if (! $product) {
                abort(422, 'This product is not available.');
            }

            $cart = Carts::firstOrCreate(['user_id' => $request->user()->id]);
            $item = $cart->items()
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            $qty = ($item?->qty ?? 0) + ($validated['qty'] ?? 1);
            if ($qty > $product->qty) {
                abort(422, 'Requested quantity exceeds available stock.');
            }

            $cart->items()->updateOrCreate(
                ['product_id' => $product->id],
                ['qty' => $qty, 'price' => $product->price]
            );

            return [$cart, ! $item];
        });

        return $this->cartResponse($cart, 'Item added to cart.', $created ? 201 : 200);
    }

    public function fetchCartItem(Request $request): JsonResponse
    {
        $cart = Carts::firstOrCreate(['user_id' => $request->user()->id]);

        return $this->cartResponse($cart, 'Cart fetched successfully.');
    }

    public function UpdateCartitem(Request $request, int $cartItem): JsonResponse
    {
        $validated = $request->validate([
            'qty' => 'required|integer|min:1',
        ]);

        $cart = Carts::firstOrCreate(['user_id' => $request->user()->id]);
        $item = $cart->items()->with('product')->whereKey($cartItem)->first();

        if (! $item) {
            return response()->json([
                'status' => false,
                'message' => 'Cart item not found.',
            ], 404);
        }

        if ($item->product->status !== 'active') {
            abort(422, 'This product is not available.');
        }

        if ($validated['qty'] > $item->product->qty) {
            abort(422, 'Requested quantity exceeds available stock.');
        }

        $item->update(['qty' => $validated['qty']]);

        return $this->cartResponse($cart, 'Cart item updated successfully.');
    }

    public function RemoveCartitem(Request $request, int $cartItem): JsonResponse
    {
        $cart = Carts::firstOrCreate(['user_id' => $request->user()->id]);
        $item = $cart->items()->whereKey($cartItem)->first();

        if (! $item) {
            return response()->json([
                'status' => false,
                'message' => 'Cart item not found.',
            ], 404);
        }

        $item->delete();

        return $this->cartResponse($cart, 'Cart item removed successfully.');
    }

    private function cartResponse(Carts $cart, string $message, int $status = 200): JsonResponse
    {
        $cart->load('items.product');
        $subtotal = $cart->items->sum(
            fn (CartItem $item) => (float) $item->price * $item->qty
        );

        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => [
                'cart' => $cart,
                'item_count' => $cart->items->count(),
                'total_quantity' => $cart->items->sum('qty'),
                'subtotal' => round($subtotal, 2),
            ],
        ], $status);
    }
}
