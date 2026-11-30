<?php

namespace App\Services\Messages;

use Anthropic\Client;
use RuntimeException;

trait CallsClaude
{
    public const MODEL = 'claude-opus-5-5';

    private function complete(Client $client, string $systemPromptFile, string $user): string
    {
        $message = $client->beta->messages->create(
            maxTokens: 1024,
            messages: [['role' => 'user', 'content' => $user]],
            model: self::MODEL,
            system: file_get_contents(resource_path("prompts/{$systemPromptFile}")),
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
