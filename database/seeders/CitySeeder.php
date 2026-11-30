<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Ribeirão Preto', 'Sertãozinho', 'Cravinhos', 'Jardinópolis', 'Brodowski', 'Serrana'] as $name) {
            City::firstOrCreate(['name' => $name], ['active' => true]);
        }
    }
}
