<?php

namespace Tests\Feature;

use App\Enums\PhoneType;
use App\Models\City;
use App\Models\Lead;
use Database\Seeders\CitySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_city_seeder_creates_the_six_cities(): void
    {
        $this->seed(CitySeeder::class);

        $this->assertEqualsCanonicalizing(
            ['Ribeirão Preto', 'Sertãozinho', 'Cravinhos', 'Jardinópolis', 'Brodowski', 'Serrana'],
            City::pluck('name')->all()
        );
    }

    public function test_lead_channel_depends_on_phone_type(): void
    {
        $this->assertSame('whatsapp', Lead::factory()->make(['phone_type' => PhoneType::Celular])->channel());
        $this->assertSame('sem_whatsapp', Lead::factory()->make(['phone_type' => PhoneType::Fixo])->channel());
        $this->assertSame('sem_whatsapp', Lead::factory()->make(['phone_type' => PhoneType::Nenhum])->channel());
    }

    public function test_place_id_is_unique(): void
    {
        Lead::factory()->create(['place_id' => 'abc']);

        $this->expectException(QueryException::class);
        Lead::factory()->create(['place_id' => 'abc']);
    }

    public function test_sent_today_scope_only_counts_today(): void
    {
        Lead::factory()->create(['sent_at' => now()]);
        Lead::factory()->create(['sent_at' => now()->subDay()]);
        Lead::factory()->create(['sent_at' => null]);

        $this->assertSame(1, Lead::sentToday()->count());
    }

    public function test_sent_today_uses_sao_paulo_day(): void
    {
        // 22:00 em São Paulo = 01:00 UTC do dia seguinte
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-01 01:00:00', 'UTC'));
        Lead::factory()->create(['sent_at' => \Illuminate\Support\Carbon::parse('2026-11-30 20:00:00', 'America/Sao_Paulo')]);

        $this->assertSame(1, Lead::sentToday()->count());
    }
}
