<?php

namespace Database\Factories\Appro;

use App\Models\Appro\Storage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Appro\StorageVoucher>
 */
class StorageVoucherFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $prefix = 'BV-' . now()->format('Ym');
        $seq = $this->faker->numberBetween(1, 9999);
        return [
            'uuid' => (string) Str::uuid(),
            'code' => $prefix . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT),
            'date_voucher' => $this->faker->dateTimeBetween('-1 years', 'now'),
            'storage_id' => Storage::query()->inRandomOrder()->value('id') ?? Storage::factory(),
        ];
    }
}
