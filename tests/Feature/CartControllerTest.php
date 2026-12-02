<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_add_fetch_update_and_remove_cart_items(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();
        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/cart', [
            'product_id' => $product->id,
            'qty' => 2,
        ])->assertCreated()
            ->assertJsonPath('data.cart.items.0.qty', 2);

        $item = CartItem::firstOrFail();
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $item->cart_id,
            'product_id' => $product->id,
            'qty' => 2,
            'price' => $product->price,
        ]);

        $this->postJson('/api/cart', [
            'product_id' => $product->id,
            'qty' => 1,
        ])->assertOk()
            ->assertJsonPath('data.cart.items.0.qty', 3);

        $this->putJson("/api/cart/items/{$item->id}", ['qty' => 4])
            ->assertOk()
            ->assertJsonPath('data.cart.items.0.qty', 4)
            ->assertJsonPath('data.subtotal', 40);

        $this->getJson('/api/cart')
            ->assertOk()
            ->assertJsonPath('data.total_quantity', 4);

        $this->deleteJson("/api/cart/items/{$item->id}")
            ->assertOk()
            ->assertJsonPath('data.item_count', 0);

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_user_cannot_change_another_users_cart_item(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = $this->createProduct();

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/cart', ['product_id' => $product->id])
            ->assertCreated();

        $item = CartItem::firstOrFail();

        $this->actingAs($otherUser, 'sanctum')
            ->putJson("/api/cart/items/{$item->id}", ['qty' => 2])
            ->assertNotFound();
    }

    private function createProduct(): Product
    {
        $category = Category::create([
            'name' => 'Test category',
            'status' => 'active',
        ]);

        return Product::create([
            'name' => 'Test product',
            'category_id' => $category->id,
            'price' => 10,
            'qty' => 5,
            'status' => 'active',
            'is_featured' => 'no',
        ]);
    }
}
