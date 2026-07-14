<?php

namespace Database\Factories\Appro;

use App\Models\Appro\PurchaseVoucher;
use App\Models\Appro\Purchase;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Appro\PurchaseVoucher>
 */
class PurchaseVoucherFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'code' => PurchaseVoucher::generateCode(),
            'date' => $this->faker->dateTimeBetween('-2 years', 'now'),
            'purchase_id' => Purchase::query()->inRandomOrder()->value('id') ?? Purchase::factory(),
        ];
    }
}
