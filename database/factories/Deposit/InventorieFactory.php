<?php

namespace Database\Factories\Deposit;

use App\Models\Operation\Deposit;
use App\Models\Exploitation\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Operation\Inventory>
 */
class InventorieFactory extends Factory
{
    protected $model = \App\Models\Operation\Inventory::class;
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $virtual = $this->faker->numberBetween(1000, 80000);
        $physical = $this->faker->numberBetween(0, $virtual);
        return [
            'code' => null,
            'date_inventory' => $this->faker->dateTimeBetween('-2 years', 'now'),
            'deposit_id' => Deposit::query()->inRandomOrder()->value('id') ?? Deposit::factory(),
            'product_id' => Product::query()->inRandomOrder()->value('id') ?? Product::factory(),
            'virtual_stock' => $virtual,
            'physical_stock' => $physical,
            // 'missing' calculated in model boot
        ];
    }
}
