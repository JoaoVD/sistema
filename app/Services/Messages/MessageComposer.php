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
