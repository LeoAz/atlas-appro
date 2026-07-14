<?php

namespace Database\Factories\Deposit;

use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Operation\Compartement>
 */
class CompartementFactory extends Factory
{
    protected $model = \App\Models\Operation\Compartement::class;
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => strtoupper($this->faker->bothify('CMP-##')),
            'quantity' => $this->faker->numberBetween(0, 50000),
            'product_id' => Product::query()->inRandomOrder()->value('id') ?? Product::factory(),
            'deposit_id' => Deposit::query()->inRandomOrder()->value('id') ?? Deposit::factory(),
        ];
    }
}
