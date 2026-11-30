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
}
