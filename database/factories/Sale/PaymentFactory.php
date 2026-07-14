<?php

namespace Database\Factories\Sale;

use App\Models\Sale\Payment;
use App\Models\Sale\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Sale\Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'sale_id' => Sale::factory(),
            'client_id' => function (array $attributes) {
                return Sale::find($attributes['sale_id'])?->client_id;
            },
            'amount' => $this->faker->numberBetween(1000, 100000),
            'payment_date' => $this->faker->dateTimeBetween('-1 month', 'now'),
            'payment_method' => $this->faker->randomElement(['espèces', 'chèque', 'virement', 'OM', 'Momo']),
            'reference' => $this->faker->bothify('REF-#####-??'),
            'notes' => $this->faker->sentence(),
        ];
    }
}
