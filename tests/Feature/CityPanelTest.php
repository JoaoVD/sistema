<?php

namespace Tests\Feature;

use App\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CityPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_cities(): void
    {
        City::factory()->create(['name' => 'Serrana']);

        $this->get('/cities')->assertOk()->assertSee('Serrana');
    }

    public function test_adds_city_as_active(): void
    {
        $this->post('/cities', ['name' => 'Batatais'])->assertRedirect();

        $this->assertTrue(City::where('name', 'Batatais')->first()->active);
    }

    public function test_rejects_duplicate_city(): void
    {
        City::factory()->create(['name' => 'Batatais']);

        $this->post('/cities', ['name' => 'Batatais'])->assertSessionHasErrors('name');
        $this->assertSame(1, City::where('name', 'Batatais')->count());
    }

    public function test_toggle_flips_active(): void
    {
        $city = City::factory()->create(['active' => true]);

        $this->patch("/cities/{$city->id}/toggle")->assertRedirect();
        $this->assertFalse($city->refresh()->active);

        $this->patch("/cities/{$city->id}/toggle");
        $this->assertTrue($city->refresh()->active);
    }
}
