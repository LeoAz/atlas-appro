<?php

namespace Database\Factories\Appro;

use App\Models\Appro\Loading;
use App\Models\Operation\Deposit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Appro\Storage>
 */
class StorageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $qty = $this->faker->numberBetween(100, 50000);
        $remaining = $this->faker->numberBetween(0, $qty);
        return [
            'storage_date' => $this->faker->dateTimeBetween('-1 years', 'now'),
            'quantity' => $qty,
            'remaining_quantity' => $remaining,
            'loading_id' => Loading::query()->inRandomOrder()->value('id') ?? Loading::factory(),
            'status' => $this->faker->randomElement(['Validé', 'En attente']),
            'deposit_id' => Deposit::query()->inRandomOrder()->value('id') ?? Deposit::factory(),
        ];
    }
}
