<?php

namespace Database\Factories\Deposit;

use App\Models\Exploitation\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Operation\Deposit>
 */
class DepositFactory extends Factory
{
    protected $model = \App\Models\Operation\Deposit::class;
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => null, // generated in model
            'name' => 'Depot ' . strtoupper($this->faker->lexify('??')),
            'capacity' => $this->faker->numberBetween(100000, 1000000),
            'is_stokage' => $this->faker->boolean(70),
            'provider_id' => Provider::query()->inRandomOrder()->value('id') ?? Provider::factory(),
            'city' => $this->faker->city(),
        ];
    }
}
