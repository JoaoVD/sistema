<?php

namespace Tests\Unit;

use App\Services\Messages\ClaudeFollowUpWriter;
use PHPUnit\Framework\TestCase;

class ClaudeFollowUpWriterPromptTest extends TestCase
{
    public function test_prompt_includes_first_message_sender_and_niche(): void
    {
        $prompt = ClaudeFollowUpWriter::userPrompt([
            'niche' => 'petshop', 'business_name' => 'Pet Feliz',
            'sender_name' => 'João Vitor', 'first_message' => 'Oi, tudo bem? Aqui é o João Vitor...',
        ]);

        $this->assertStringContainsString("Primeira mensagem enviada:\nOi, tudo bem? Aqui é o João Vitor...", $prompt);
        $this->assertStringContainsString('Seu nome: João Vitor', $prompt);
        $this->assertStringContainsString('Pet Feliz (pet shop)', $prompt);
    }
}
