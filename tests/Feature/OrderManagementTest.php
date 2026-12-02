<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Carts;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_only_view_their_own_orders(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $customerOrder = $this->createOrder($customer);
        $this->createOrder($otherCustomer);

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data.orders')
            ->assertJsonPath('data.orders.0.id', $customerOrder->id);
    }

    public function test_checkout_creates_an_order_with_items_and_decreases_stock(): void
    {
        $customer = User::factory()->create();
        $category = Category::create(['name' => 'Test category', 'status' => 'active']);
        $product = Product::create([
            'name' => 'Test dish',
            'category_id' => $category->id,
            'price' => 10,
            'qty' => 3,
            'status' => 'active',
            'is_featured' => 'no',
        ]);
        $cart = Carts::create(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'qty' => 2,
            'price' => 10,
        ]);

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/orders', [
                'name' => $customer->name,
                'email' => $customer->email,
                'address' => 'Test address',
                'city' => 'Test city',
                'state' => 'Test state',
                'zip' => '12345',
                'country' => 'Test country',
                'mobile' => '1234567890',
                'payment_method' => 'COD',
            ])
            ->assertCreated()
            ->assertJsonPath('data.order.status', 'pending')
            ->assertJsonPath('data.order.items.0.product_id', $product->id);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'qty' => 1]);
        $this->assertDatabaseMissing('cart_items', ['cart_id' => $cart->id]);
    }

    public function test_only_admins_can_manage_orders_and_cancellation_restores_stock(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $category = Category::create(['name' => 'Test category', 'status' => 'active']);
        $product = Product::create([
            'name' => 'Test dish',
            'category_id' => $category->id,
            'price' => 10,
            'qty' => 3,
            'status' => 'active',
            'is_featured' => 'no',
        ]);
        $order = $this->createOrder($customer);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'name' => $product->name,
            'qty' => 2,
            'total' => 20,
        ]);

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/admin/orders')
            ->assertForbidden();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'out_for_delivery'])
            ->assertOk()
            ->assertJsonPath('data.order.status', 'out_for_delivery');

        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('data.order.status', 'cancelled');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'qty' => 5,
        ]);

        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'delivered'])
            ->assertUnprocessable();
    }

    private function createOrder(User $user): Order
    {
        return Order::create([
            'user_id' => $user->id,
            'grand_total' => 25,
            'sub_total' => 20,
            'discount' => 0,
            'delivery_charges' => 5,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '1234567890',
            'mobile' => '1234567890',
            'address' => 'Test address',
            'city' => 'Test city',
            'state' => 'Test state',
            'zip' => '12345',
            'country' => 'Test country',
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
        ]);
    }
}
