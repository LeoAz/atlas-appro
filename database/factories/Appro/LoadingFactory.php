<?php

namespace Database\Factories\Appro;

use App\Models\Exploitation\Product;
use App\Models\Exploitation\Provider;
use App\Models\Exploitation\Vehicle;
use App\Models\Operation\Deposit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Appro\Loading>
 */
class LoadingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date_loading' => $this->faker->dateTimeBetween('-1 years', 'now'),
            'destination' => $this->faker->city(),
            'status' => $this->faker->randomElement(['BILLED', 'UNBILLED', 'PARTIAL']),
            'quantity' => $this->faker->numberBetween(100, 30000),
            'is_closed' => $this->faker->boolean(30),
            'vehicle_id' => Vehicle::query()->inRandomOrder()->value('id') ?? Vehicle::factory(),
            'deposit_id' => Deposit::query()->inRandomOrder()->value('id') ?? Deposit::factory(),
            'product_id' => Product::query()->inRandomOrder()->value('id') ?? Product::factory(),
            'provider_id' => Provider::query()->inRandomOrder()->value('id') ?? Provider::factory(),
        ];
    }
}
