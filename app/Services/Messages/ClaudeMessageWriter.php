<?php

namespace App\Services\Messages;

use Anthropic\Client;
use RuntimeException;

class ClaudeMessageWriter implements MessageWriter
{
    public const MODEL = 'claude-opus-5-5';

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

        $message = $this->client->beta->messages->create(
            maxTokens: 1024,
            messages: [['role' => 'user', 'content' => $user]],
            model: self::MODEL,
            system: file_get_contents(resource_path('prompts/message_system.md')),
            outputConfig: ['effort' => 'low'],
            fallbacks: 'default',
            betas: ['server-side-fallback-2026-07-01'],
        );

        if ($message->stopReason === 'refusal') {
            throw new RuntimeException('O modelo recusou gerar a mensagem.');
        }

        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }

        if (trim($text) === '') {
            throw new RuntimeException('O modelo devolveu uma mensagem vazia.');
        }

        return $text;
    }
}
