<?php

namespace App\Services\Messages;

use Anthropic\Client;

class ClaudeFollowUpWriter implements FollowUpWriter
{
    use CallsClaude;

    public function __construct(private Client $client) {}

    public static function userPrompt(array $context): string
    {
        $nicho = $context['niche'] === 'petshop' ? 'pet shop' : 'restaurante';
        $nome = ($context['sender_name'] ?? '') !== '' ? $context['sender_name'] : '(não informado)';

        return "Seu nome: {$nome}\n"
            ."Estabelecimento: {$context['business_name']} ({$nicho}).\n"
            ."Primeira mensagem enviada:\n{$context['first_message']}";
    }

    public function write(array $context): string
    {
        return $this->complete($this->client, 'followup_system.md', self::userPrompt($context));
    }
}
