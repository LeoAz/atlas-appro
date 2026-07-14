<?php

namespace Database\Factories\Sale;

use App\Models\Sale\Item;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Sale\Delivery>
 */
class DeliveryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = $this->faker->numberBetween(1, 200);
        $delivered = $this->faker->numberBetween(0, $quantity);
        return [
            'uuid' => (string) Str::uuid(),
            'code' => 'DLV-' . strtoupper($this->faker->bothify('########')),
            'date_delivery' => $this->faker->dateTimeBetween('-1 years', 'now'),
            'vehicle' => strtoupper($this->faker->bothify('??-####-??')),
            'product' => ucfirst($this->faker->word()),
            'customer' => $this->faker->company(),
            'quantity' => $quantity,
            'delivery_quantity' => $delivered,
            'missing' => $quantity - $delivered,
            'description' => $this->faker->sentence(),
            'item_id' => Item::query()->inRandomOrder()->value('id') ?? Item::factory(),
        ];
    }
}
