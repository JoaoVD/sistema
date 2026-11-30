<?php

namespace App\Services\Messages;

use App\Models\Lead;

class MessageComposer
{
    public function __construct(private MessageWriter $writer) {}

    /**
     * @return array{text:string, variant:string}
     */
    public function compose(Lead $lead): array
    {
        $variant = $this->chooseVariant($lead);

        $text = trim($this->writer->write([
            'niche' => $lead->niche->value,
            'business_name' => $lead->name,
            'city' => $lead->city->name,
            'locality' => $lead->city->isHome() ? 'sou daqui de Ribeirão' : 'sou aqui de Ribeirão, pertinho de vocês',
            'signals' => $this->signals($lead->audit ?? []),
            'variant' => $variant,
            'facts' => $this->facts($lead),
            'sender_name' => (string) config('prospect.sender_name'),
        ]));

        return ['text' => $text."\n\n".config('prospect.optout_line'), 'variant' => $variant];
    }

    private function chooseVariant(Lead $lead): string
    {
        $counts = Lead::where('niche', $lead->niche)
            ->whereNotNull('variant')
            ->whereKeyNot($lead->getKey())
            ->selectRaw('variant, count(*) as total')
            ->groupBy('variant')
            ->pluck('total', 'variant');

        return ($counts['B'] ?? 0) < ($counts['A'] ?? 0) ? 'B' : 'A';
    }

    /**
     * Fatos reais e verificáveis sobre o negócio — a única base permitida para elogios.
     *
     * @return list<string>
     */
    private function facts(Lead $lead): array
    {
        $facts = [];

        if ($lead->rating >= 4.0 && $lead->reviews_count >= 5) {
            $facts[] = sprintf('nota %s no Google com %d avaliações', number_format($lead->rating, 1, ',', ''), $lead->reviews_count);
        }

        if ($bairro = $this->neighborhood($lead->address)) {
            $facts[] = "fica no bairro {$bairro}";
        }

        $audit = $lead->audit ?? [];
        if (! empty($audit['site_title'])) {
            $facts[] = "título do site: \"{$audit['site_title']}\"";
        }
        if (! empty($audit['site_description'])) {
            $facts[] = "descrição do site: \"{$audit['site_description']}\"";
        }

        return $facts;
    }

    /**
     * "R. Garibaldi, 1200 - Jardim Sumaré, Ribeirão Preto - SP, ..." => "Jardim Sumaré"
     */
    private function neighborhood(?string $address): ?string
    {
        $parts = explode(' - ', (string) $address);
        if (count($parts) < 3) {
            return null;
        }
        $bairro = trim(explode(',', $parts[1])[0]);

        return $bairro !== '' && ! preg_match('/\d/', $bairro) ? $bairro : null;
    }

    /**
     * @return list<string>
     */
    private function signals(array $audit): array
    {
        if ($audit === []) {
            return [];
        }

        $signals = [];

        if (! ($audit['has_site'] ?? false)) {
            $signals[] = isset($audit['social']) ? 'não tem site próprio, só rede social' : 'não tem site';
        } elseif (! ($audit['reachable'] ?? false)) {
            if (! ($audit['unverified'] ?? false)) {
                $signals[] = 'o site não está abrindo';
            }
        } else {
            if (! ($audit['mobile_viewport'] ?? false)) {
                $signals[] = 'site não se adapta ao celular';
            }
            if (! ($audit['https'] ?? false)) {
                $signals[] = 'site sem cadeado de segurança (sem HTTPS)';
            }
            if (($audit['copyright_year'] ?? null) && $audit['copyright_year'] <= now()->year - 3) {
                $signals[] = "site parece desatualizado (rodapé de {$audit['copyright_year']})";
            }
        }

        foreach ($audit['third_party'] ?? [] as $system) {
            $signals[] = "usam {$system}";
        }

        return $signals;
    }
}
