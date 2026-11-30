<?php

namespace Tests\Feature;

use App\Enums\Niche;
use App\Models\City;
use App\Models\Lead;
use App\Services\Messages\MessageComposer;
use App\Services\Messages\MessageWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class MessageComposerTest extends TestCase
{
    use RefreshDatabase;

    public array $contexts = [];

    private function fakeWriter(string|\Throwable $reply = 'Oi!'): void
    {
        $test = $this;
        $this->app->instance(MessageWriter::class, new class($reply, $test) implements MessageWriter
        {
            public function __construct(private string|\Throwable $reply, private $test) {}

            public function write(array $context): string
            {
                $this->test->contexts[] = $context;
                if ($this->reply instanceof \Throwable) {
                    throw $this->reply;
                }

                return $this->reply;
            }
        });
    }

    public function test_appends_optout_line_once(): void
    {
        $this->fakeWriter('  Oi!  ');
        $lead = Lead::factory()->create();

        $result = app(MessageComposer::class)->compose($lead);

        $this->assertSame("Oi!\n\nSe preferir não receber mais mensagens minhas, é só responder SAIR.", $result['text']);
    }

    public function test_alternates_variants_per_niche(): void
    {
        $this->fakeWriter();
        Lead::factory()->create(['niche' => Niche::Petshop, 'variant' => 'A']);
        $pet = Lead::factory()->create(['niche' => Niche::Petshop]);
        $rest = Lead::factory()->create(['niche' => Niche::Restaurante]);

        $this->assertSame('B', app(MessageComposer::class)->compose($pet)['variant']);
        $this->assertSame('A', app(MessageComposer::class)->compose($rest)['variant']);
    }

    public function test_locality_phrase_depends_on_city(): void
    {
        $this->fakeWriter();
        $home = Lead::factory()->for(City::factory()->state(['name' => 'Ribeirão Preto']))->create();
        $other = Lead::factory()->for(City::factory()->state(['name' => 'Sertãozinho']))->create();

        app(MessageComposer::class)->compose($home);
        app(MessageComposer::class)->compose($other);

        $this->assertSame('sou daqui de Ribeirão', $this->contexts[0]['locality']);
        $this->assertSame('sou aqui de Ribeirão, pertinho de vocês', $this->contexts[1]['locality']);
        $this->assertSame('Sertãozinho', $this->contexts[1]['city']);
    }

    public function test_signals_are_derived_from_audit(): void
    {
        $this->fakeWriter();
        $lead = Lead::factory()->create(['audit' => [
            'has_site' => true, 'reachable' => true, 'https' => true, 'mobile_viewport' => false,
            'copyright_year' => null, 'third_party' => ['Goomer'], 'error' => null,
        ]]);

        app(MessageComposer::class)->compose($lead);

        $this->assertContains('site não se adapta ao celular', $this->contexts[0]['signals']);
        $this->assertContains('usam Goomer', $this->contexts[0]['signals']);
        $this->assertSame('petshop', $this->contexts[0]['niche']);
        $this->assertSame($lead->name, $this->contexts[0]['business_name']);
    }

    public function test_writer_failure_bubbles_up(): void
    {
        $this->fakeWriter(new RuntimeException('api fora'));
        $lead = Lead::factory()->create();

        $this->expectException(RuntimeException::class);
        app(MessageComposer::class)->compose($lead);
    }

    public function test_unverified_site_gives_no_pain_signal(): void
    {
        $this->fakeWriter();
        $lead = Lead::factory()->create(['audit' => [
            'has_site' => true, 'reachable' => false, 'unverified' => true, 'https' => false, 'mobile_viewport' => false,
            'copyright_year' => null, 'third_party' => [], 'error' => 'HTTP 403',
        ]]);

        app(MessageComposer::class)->compose($lead);

        $this->assertSame([], $this->contexts[0]['signals']);
    }

    public function test_facts_include_rating_neighborhood_and_site(): void
    {
        $this->fakeWriter();
        $city = City::factory()->create(['name' => 'Ribeirão Preto']);
        $lead = Lead::factory()->for($city)->create([
            'rating' => 4.8, 'reviews_count' => 290,
            'address' => 'R. Garibaldi, 1200 - Jardim Sumaré, Ribeirão Preto - SP, 14025-190, Brasil',
            'audit' => ['has_site' => true, 'reachable' => true, 'https' => true, 'mobile_viewport' => true,
                'copyright_year' => null, 'third_party' => [], 'error' => null,
                'site_title' => 'Pet Feliz | Banho e Tosa', 'site_description' => 'Cuidamos do seu pet com carinho.'],
        ]);

        app(MessageComposer::class)->compose($lead);

        $facts = $this->contexts[0]['facts'];
        $this->assertContains('nota 4,8 no Google com 290 avaliações', $facts);
        $this->assertContains('fica no bairro Jardim Sumaré', $facts);
        $this->assertContains('título do site: "Pet Feliz | Banho e Tosa"', $facts);
        $this->assertContains('descrição do site: "Cuidamos do seu pet com carinho."', $facts);
    }

    public function test_low_or_thin_rating_is_not_a_fact(): void
    {
        $this->fakeWriter();
        $low = Lead::factory()->create(['rating' => 3.6, 'reviews_count' => 80, 'address' => null]);
        $thin = Lead::factory()->create(['rating' => 5.0, 'reviews_count' => 3, 'address' => null]);

        app(MessageComposer::class)->compose($low);
        app(MessageComposer::class)->compose($thin);

        $this->assertSame([], $this->contexts[0]['facts']);
        $this->assertSame([], $this->contexts[1]['facts']);
    }

    public function test_sender_name_comes_from_config(): void
    {
        config(['prospect.sender_name' => 'João Vitor']);
        $this->fakeWriter();

        app(MessageComposer::class)->compose(Lead::factory()->create());

        $this->assertSame('João Vitor', $this->contexts[0]['sender_name']);
    }
}
