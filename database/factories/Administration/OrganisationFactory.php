<?php

namespace Database\Factories\Administration;

use App\Models\Administration\Organisation;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrganisationFactory extends Factory
{
    protected $model = Organisation::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company(),
            'acronym' => $this->faker->unique()->lexify('????'),
            'address' => $this->faker->address(),
            'nif' => $this->faker->numerify('NIF-#########'),
            'tel' => $this->faker->phoneNumber(),
            'fax' => $this->faker->phoneNumber(),
            'cell' => $this->faker->phoneNumber(),
            'bp' => $this->faker->postcode(),
            'email' => $this->faker->companyEmail(),
            'logo' => null,
        ];
    }
}
