<?php

namespace Tests\Feature;

use App\Enums\Niche;
use App\Enums\PhoneType;
use App\Models\City;
use App\Models\Lead;
use App\Services\LeadImporter;
use App\Services\Messages\MessageWriter;
use App\Services\SiteAuditor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProspectRunTest extends TestCase
{
    use RefreshDatabase;

    public array $importedCities = [];

    protected function setUp(): void
    {
        parent::setUp();
        $test = $this;

        $this->app->instance(LeadImporter::class, new class($test) extends LeadImporter
        {
            public function __construct(private $test) {}

            public function import(Niche $niche, City $city): array
            {
                $this->test->importedCities[] = $city->name;
                if ($city->name === 'Quebrada') {
                    throw new \RuntimeException('Google Places respondeu 429');
                }

                return ['created' => 1, 'updated' => 0, 'skipped_blocked' => 0];
            }
        });

        $this->app->instance(SiteAuditor::class, new class extends SiteAuditor
        {
            public function audit(?string $url): array
            {
                return ['has_site' => false, 'reachable' => false, 'https' => false, 'mobile_viewport' => false,
                    'copyright_year' => null, 'third_party' => [], 'error' => null];
            }
        });
    }

    private function writer(callable $fn): void
    {
        $this->app->instance(MessageWriter::class, new class($fn) implements MessageWriter
        {
            public function __construct(private $fn) {}

            public function write(array $context): string
            {
                return ($this->fn)($context);
            }
        });
    }

    public function test_runs_full_pipeline_for_niche(): void
    {
        $this->writer(fn () => 'Oi!');
        $rp = City::factory()->create(['name' => 'Ribeirão Preto']);
        City::factory()->create(['name' => 'Inativa', 'active' => false]);
        $lead = Lead::factory()->for($rp)->create(['niche' => Niche::Petshop]);

        $this->artisan('prospect:run', ['niche' => 'petshop'])->assertExitCode(0);

        $lead->refresh();
        $this->assertNotNull($lead->audited_at);
        $this->assertSame(40, $lead->score);
        $this->assertStringStartsWith('Oi!', $lead->message);
        $this->assertSame('A', $lead->variant);
        $this->assertSame(['Ribeirão Preto'], $this->importedCities);
    }

    public function test_city_option_limits_search(): void
    {
        $this->writer(fn () => 'Oi!');
        City::factory()->create(['name' => 'Ribeirão Preto']);
        City::factory()->create(['name' => 'Serrana']);

        $this->artisan('prospect:run', ['niche' => 'petshop', '--city' => ['Serrana']])->assertExitCode(0);

        $this->assertSame(['Serrana'], $this->importedCities);
    }

    public function test_composer_failure_does_not_stop_run(): void
    {
        $calls = 0;
        $this->writer(function () use (&$calls) {
            if (++$calls === 1) {
                throw new \RuntimeException('api fora');
            }

            return 'Oi!';
        });
        Lead::factory()->count(2)->create(['niche' => Niche::Petshop]);

        $this->artisan('prospect:run', ['niche' => 'petshop', '--skip-search' => true])
            ->expectsOutputToContain('api fora')
            ->expectsTable(['Etapa', 'Quantidade'], [
                ['Importados', 0], ['Atualizados', 0], ['Bloqueados', 0], ['Auditados', 2],
                ['Mensagens geradas', 1], ['Falhas', 1], ['Sem WhatsApp', 0],
            ])
            ->assertExitCode(0);

        $this->assertSame(1, Lead::whereNotNull('message')->count());
    }

    public function test_sem_whatsapp_leads_get_no_message(): void
    {
        $this->writer(fn () => 'Oi!');
        $lead = Lead::factory()->create(['niche' => Niche::Petshop, 'phone_type' => PhoneType::Fixo]);

        $this->artisan('prospect:run', ['niche' => 'petshop', '--skip-search' => true])->assertExitCode(0);

        $this->assertNull($lead->refresh()->message);
        $this->assertNotNull($lead->audited_at);
    }

    public function test_invalid_niche_fails(): void
    {
        $this->artisan('prospect:run', ['niche' => 'padaria'])->assertExitCode(1);
    }

    public function test_places_error_on_one_city_does_not_abort_run(): void
    {
        $this->writer(fn () => 'Oi!');
        City::factory()->create(['name' => 'Quebrada']);
        $ok = City::factory()->create(['name' => 'Serrana']);
        $lead = Lead::factory()->for($ok)->create(['niche' => Niche::Petshop]);

        $this->artisan('prospect:run', ['niche' => 'petshop'])
            ->expectsOutputToContain('429')
            ->assertExitCode(0);

        $this->assertContains('Serrana', $this->importedCities);
        $this->assertNotNull($lead->refresh()->message);
    }
}
