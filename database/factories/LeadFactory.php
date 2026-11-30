<?php

namespace Database\Factories;

use App\Enums\LeadStatus;
use App\Enums\Niche;
use App\Enums\PhoneType;
use App\Models\City;
use Illuminate\Database\Eloquent\Factories\Factory;

class LeadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'place_id' => fake()->unique()->uuid(),
            'niche' => Niche::Petshop,
            'city_id' => City::factory(),
            'name' => fake()->company(),
            'address' => fake()->address(),
            'phone_raw' => '(16) 99123-4567',
            'phone_e164' => '55169'.fake()->unique()->numerify('########'),
            'phone_type' => PhoneType::Celular,
            'website' => null,
            'maps_url' => 'https://maps.google.com/?cid=1',
            'status' => LeadStatus::Novo,
        ];
    }
}
