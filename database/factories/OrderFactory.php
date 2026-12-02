<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subTotal = fake()->randomFloat(2, 50, 500);
        $delivery = 10.00;
        $discount = fake()->randomFloat(2, 0, 20);
        $grandTotal = $subTotal + $delivery - $discount;

        return [
            'user_id' => User::factory(),
            'sub_total' => $subTotal,
            'delivery_charges' => $delivery,
            'discount' => $discount,
            'grand_total' => $grandTotal,
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'city' => fake()->city(),
            'state' => fake()->state(),
            'zip' => fake()->postcode(),
            'status' => fake()->randomElement(['pending', 'out_for_delivery', 'delivered', 'cancelled']),
            'payment_method' => fake()->randomElement(['cod', 'stripe']),
            'payment_status' => fake()->randomElement(['paid', 'unpaid']),
        ];
    }
}
