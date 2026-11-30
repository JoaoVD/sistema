<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\Niche;
use App\Enums\PhoneType;
use App\Models\BlockedPhone;
use App\Models\City;
use App\Models\Lead;
use App\Services\LeadImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LeadImporterTest extends TestCase
{
    use RefreshDatabase;

    private function place(string $id, string $name, string $phone): array
    {
        return [
            'id' => $id,
            'displayName' => ['text' => $name, 'languageCode' => 'pt-BR'],
            'formattedAddress' => 'Rua X, 100 - Ribeirão Preto - SP',
            'nationalPhoneNumber' => $phone,
            'websiteUri' => 'https://exemplo.com.br/',
            'rating' => 4.6,
            'userRatingCount' => 120,
            'googleMapsUri' => 'https://maps.google.com/?cid='.$id,
        ];
    }

    private string $firstName = 'Pet Feliz';

    private bool $faked = false;

    private function fakePlaces(string $firstName = 'Pet Feliz'): void
    {
        $this->firstName = $firstName;
        if ($this->faked) {
            return;
        }
        $this->faked = true;
        Http::fake([
            'places.googleapis.com/*' => fn () => Http::response(['places' => [
                $this->place('p1', $this->firstName, '(16) 99123-4567'),
                $this->place('p2', 'Cantina Boa', '(16) 3610-1234'),
            ]]),
        ]);
    }

    public function test_import_creates_leads_with_classified_phone(): void
    {
        $this->fakePlaces();
        $city = City::factory()->create(['name' => 'Ribeirão Preto']);

        $result = app(LeadImporter::class)->import(Niche::Petshop, $city);

        $this->assertSame(['created' => 2, 'updated' => 0, 'skipped_blocked' => 0], $result);
        $p1 = Lead::where('place_id', 'p1')->first();
        $this->assertSame(PhoneType::Celular, $p1->phone_type);
        $this->assertSame('5516991234567', $p1->phone_e164);
        $this->assertSame('Pet Feliz', $p1->name);
        $this->assertSame(Niche::Petshop, $p1->niche);
        $this->assertSame(PhoneType::Fixo, Lead::where('place_id', 'p2')->first()->phone_type);
        Http::assertSent(fn (Request $r) => $r['textQuery'] === 'pet shop em Ribeirão Preto, SP'
            && $r->hasHeader('X-Goog-FieldMask'));
    }

    public function test_reimport_does_not_duplicate_or_reset_status(): void
    {
        $city = City::factory()->create(['name' => 'Ribeirão Preto']);
        $this->fakePlaces();
        app(LeadImporter::class)->import(Niche::Petshop, $city);

        $sentAt = now()->subDay()->startOfSecond();
        Lead::where('place_id', 'p1')->update([
            'status' => LeadStatus::Enviado, 'message' => 'x', 'variant' => 'A', 'sent_at' => $sentAt,
        ]);

        $this->fakePlaces('Pet Feliz Novo Nome');
        $result = app(LeadImporter::class)->import(Niche::Petshop, $city);

        $this->assertSame(2, Lead::count());
        $this->assertSame(2, $result['updated']);
        $p1 = Lead::where('place_id', 'p1')->first();
        $this->assertSame('Pet Feliz Novo Nome', $p1->name);
        $this->assertSame(LeadStatus::Enviado, $p1->status);
        $this->assertSame('x', $p1->message);
        $this->assertSame('A', $p1->variant);
        $this->assertTrue($p1->sent_at->equalTo($sentAt));
    }

    public function test_blocked_phone_is_skipped(): void
    {
        BlockedPhone::create(['phone_e164' => '5516991234567']);
        $this->fakePlaces();
        $city = City::factory()->create();

        $result = app(LeadImporter::class)->import(Niche::Petshop, $city);

        $this->assertSame(1, $result['skipped_blocked']);
        $this->assertSame(1, Lead::count());
    }

    public function test_follows_next_page_token(): void
    {
        Http::fakeSequence('places.googleapis.com/*')
            ->push(['places' => [$this->place('p1', 'A', '(16) 99123-4567')], 'nextPageToken' => 'tok'])
            ->push(['places' => [$this->place('p2', 'B', '(16) 99123-4568')]]);
        $city = City::factory()->create();

        app(LeadImporter::class)->import(Niche::Restaurante, $city);

        Http::assertSentCount(2);
        $this->assertSame(2, Lead::count());
        Http::assertSent(fn (Request $r) => ($r['pageToken'] ?? null) === 'tok');
    }

    public function test_api_error_throws(): void
    {
        Http::fake(['places.googleapis.com/*' => Http::response(['error' => 'bad key'], 403)]);
        $city = City::factory()->create();

        $this->expectException(\RuntimeException::class);
        app(LeadImporter::class)->import(Niche::Petshop, $city);
    }
}
