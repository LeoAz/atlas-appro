<?php

namespace Database\Factories\Sale;

use App\Models\Sale\Sale;
use App\Models\Appro\Loading;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Sale\Item>
 */
class ItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = $this->faker->numberBetween(1, 200);
        $unit = $this->faker->numberBetween(500, 5000);
        return [
            'sale_id' => Sale::query()->inRandomOrder()->value('id') ?? Sale::factory(),
            'loading_id' => Loading::query()->inRandomOrder()->value('id') ?? Loading::factory(),
            'quantity' => $quantity,
            'unit_price' => $unit,
            'missing' => $this->faker->numberBetween(0, intdiv($quantity, 5)),
            'total_price' => $quantity * $unit,
        ];
    }
}
