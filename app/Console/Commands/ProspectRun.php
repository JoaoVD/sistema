<?php

namespace App\Console\Commands;

use App\Enums\LeadStatus;
use App\Enums\Niche;
use App\Enums\PhoneType;
use App\Models\City;
use App\Models\Lead;
use App\Services\LeadImporter;
use App\Services\LeadScorer;
use App\Services\Messages\MessageComposer;
use App\Services\SiteAuditor;
use Illuminate\Console\Command;
use Throwable;

class ProspectRun extends Command
{
    protected $signature = 'prospect:run {niche : petshop ou restaurante}
        {--city=* : Só estas cidades (nome exato)}
        {--skip-search : Não buscar no Google, só auditar e gerar mensagens}
        {--limit=50 : Máximo de mensagens geradas nesta execução}';

    protected $description = 'Busca, audita, pontua e gera mensagens para um nicho';

    public function handle(LeadImporter $importer, SiteAuditor $auditor, LeadScorer $scorer, MessageComposer $composer): int
    {
        $niche = Niche::tryFrom($this->argument('niche'));
        if (! $niche) {
            $this->error('Nicho inválido. Use: petshop ou restaurante.');

            return self::FAILURE;
        }

        $stats = ['created' => 0, 'updated' => 0, 'skipped_blocked' => 0, 'audited' => 0, 'messages' => 0, 'failures' => 0];

        if (! $this->option('skip-search')) {
            $cities = City::where('active', true)
                ->when($this->option('city'), fn ($q, $names) => $q->whereIn('name', $names))
                ->get();

            foreach ($cities as $city) {
                $this->info("Buscando {$niche->value} em {$city->name}...");
                try {
                    $r = $importer->import($niche, $city);
                } catch (Throwable $e) {
                    $stats['failures']++;
                    $this->warn("Falha na busca em {$city->name}: {$e->getMessage()}");
                    continue;
                }
                foreach (['created', 'updated', 'skipped_blocked'] as $k) {
                    $stats[$k] += $r[$k];
                }
            }
        }

        Lead::where('niche', $niche)->whereNull('audited_at')->each(function (Lead $lead) use ($auditor, $scorer, &$stats) {
            $audit = $auditor->audit($lead->website);
            $lead->update(['audit' => $audit, 'audited_at' => now(), 'score' => $scorer->score($audit)]);
            $stats['audited']++;
        });

        $toCompose = Lead::with('city')
            ->where('niche', $niche)
            ->where('status', LeadStatus::Novo)
            ->where('phone_type', PhoneType::Celular)
            ->whereNull('message')
            ->orderByDesc('score')
            ->limit((int) $this->option('limit'))
            ->get();

        foreach ($toCompose as $lead) {
            try {
                $composed = $composer->compose($lead);
                $lead->update(['message' => $composed['text'], 'variant' => $composed['variant']]);
                $stats['messages']++;
            } catch (Throwable $e) {
                $stats['failures']++;
                $this->warn("Falha ao gerar mensagem para {$lead->name}: {$e->getMessage()}");
            }
        }

        $semWhatsapp = Lead::where('niche', $niche)->where('phone_type', '!=', PhoneType::Celular)->count();

        $this->table(['Etapa', 'Quantidade'], [
            ['Importados', $stats['created']],
            ['Atualizados', $stats['updated']],
            ['Bloqueados', $stats['skipped_blocked']],
            ['Auditados', $stats['audited']],
            ['Mensagens geradas', $stats['messages']],
            ['Falhas', $stats['failures']],
            ['Sem WhatsApp', $semWhatsapp],
        ]);

        return self::SUCCESS;
    }
}
