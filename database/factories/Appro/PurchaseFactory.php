<?php

namespace Database\Factories\Appro;

use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use App\Models\Exploitation\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Appro\Purchase>
 */
class PurchaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = $this->faker->numberBetween(100, 20000);
        $unit = $this->faker->numberBetween(300, 4000);
        return [
            'date_purchase' => $this->faker->dateTimeBetween('-2 years', 'now'),
            'quantity' => $quantity,
            'unit_price' => $unit,
            'total_price' => $quantity * $unit,
            'deposit_id' => Deposit::query()->inRandomOrder()->value('id') ?? Deposit::factory(),
            'product_id' => Product::query()->inRandomOrder()->value('id') ?? Product::factory(),
            'provider_id' => Provider::query()->inRandomOrder()->value('id') ?? Provider::factory(),
        ];
    }
}
