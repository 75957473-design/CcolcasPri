<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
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
        return [
            'order_code' => 'ORD-' . date('Ymd') . '-' . strtoupper(fake()->unique()->lexify('?????')),
            'user_id' => \App\Models\User::factory(),
            'total_amount' => fake()->randomFloat(2, 10, 500),
            'status' => \App\Models\Order::STATUS_PENDIENTE_PAGO,
            'shipping_address' => fake()->address(),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
