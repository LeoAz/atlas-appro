<?php

namespace Database\Seeders;

use App\Models\Administration\Organisation;
use Illuminate\Database\Seeder;

class OrganisationSeeder extends Seeder
{
    public function run(): void
    {
        if (Organisation::query()->count() === 0) {
            Organisation::factory()->create([
                'name' => 'ATLAS LOGISTIQUE',
                'acronym' => 'AL',
            ]);
        }
    }
}
