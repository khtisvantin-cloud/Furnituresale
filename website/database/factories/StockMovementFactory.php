<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $product = Product::create([
            'name' => fake()->words(2, true),
            'price' => '10.00',
            'stock' => 5,
        ]);
        $user = User::factory()->create();

        return [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'movement_type' => 'opening_balance',
            'quantity_delta' => 5,
            'stock_before' => 0,
            'stock_after' => 5,
            'reason' => 'Opening stock.',
            'reference_type' => 'product',
            'reference_id' => $product->id,
        ];
    }
}
