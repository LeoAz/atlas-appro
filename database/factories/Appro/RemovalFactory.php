<?php

namespace Database\Factories\Appro;

use App\Models\Appro\Loading;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Appro\Removal>
 */
class RemovalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date_removal' => $this->faker->dateTimeBetween('-1 years', 'now'),
            'loading_id' => Loading::query()->inRandomOrder()->value('id') ?? Loading::factory(),
        ];
    }
}
