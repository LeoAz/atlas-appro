<?php

namespace Database\Factories\Sale;

use App\Models\Exploitation\Client;
use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Sale\Sale>
 */
class SaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = $this->faker->numberBetween(10, 1000);
        $unit = $this->faker->numberBetween(500, 5000);
        $total = $quantity * $unit;
        $payment = $this->faker->numberBetween(0, $total);
        return [
            'uuid' => (string) Str::uuid(),
            'code' => 'SALE-' . strtoupper($this->faker->bothify('########')),
            'type' => $this->faker->randomElement(['Vente chargement', 'Vente sur depôt']),
            'sale_date' => $this->faker->dateTimeBetween('-1 years', 'now'),
            'quantity' => $quantity,
            'unit_price' => $unit,
            'sale_total' => $total,
            'payment' => $payment,
            'sale_remaining' => $total - $payment,
            'sale_status' => $this->faker->randomElement(['OPENED', 'CLOSED', 'PENDING']),
            'client_id' => Client::query()->inRandomOrder()->value('id') ?? Client::factory(),
            'deposit_id' => Deposit::query()->inRandomOrder()->value('id') ?? Deposit::factory(),
            'product_id' => Product::query()->inRandomOrder()->value('id') ?? Product::factory(),
        ];
    }
}
