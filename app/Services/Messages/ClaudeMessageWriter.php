<?php

namespace App\Services\Messages;

use Anthropic\Client;

class ClaudeMessageWriter implements MessageWriter
{
    use CallsClaude;

    public function __construct(private Client $client) {}

    public static function userPrompt(array $context): string
    {
        $nicho = $context['niche'] === 'petshop' ? 'pet shop' : 'restaurante';
        $list = fn (array $items, string $empty) => $items ? '- '.implode("\n- ", $items) : $empty;
        $nome = ($context['sender_name'] ?? '') !== '' ? $context['sender_name'] : '(não informado: não se apresente pelo nome)';
        $fatos = $list($context['facts'] ?? [], '(nenhum fato disponível: não elogie nada específico)');
        $sinais = $list($context['signals'] ?? [], '(nenhum sinal encontrado)');

        return <<<TXT
        Seu nome: {$nome}
        Estabelecimento: {$context['business_name']} ({$nicho}) em {$context['city']}.
        Expressão de localidade: "{$context['locality']}".
        Variante: {$context['variant']}.
        Fatos reais sobre o negócio (única base permitida para elogios ou observações):
        {$fatos}
        Sinais de que podem precisar de ajuda (mencione no máximo um, com delicadeza):
        {$sinais}
        TXT;
    }

    public function write(array $context): string
    {
        $user = self::userPrompt($context);

        return $this->complete($this->client, 'message_system.md', $user);
    }
}
