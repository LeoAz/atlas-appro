<?php

namespace Database\Seeders;

use App\Models\Exploitation\Vehicle;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        Vehicle::factory()->count(150)->create();
    }
}
