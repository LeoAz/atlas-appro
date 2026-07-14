<?php

namespace Database\Seeders;

use App\Models\Exploitation\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            'GASOIL',
            'SUPER',
            'JET A1',
            'FUEL'
        ];
        foreach ($products as $product) {
            Product::query()->firstOrCreate([
                'name' => $product,
                'unit_price' => fake()->numberBetween(500, 750),
            ]);
        }
    }
}
