<?php

namespace Tests\Unit;

use App\Services\Messages\ClaudeMessageWriter;
use PHPUnit\Framework\TestCase;

class ClaudeMessageWriterPromptTest extends TestCase
{
    private array $ctx = [
        'niche' => 'petshop', 'business_name' => 'Pet Feliz', 'city' => 'Ribeirão Preto',
        'locality' => 'sou daqui de Ribeirão', 'signals' => ['não tem site'], 'variant' => 'B',
        'facts' => ['nota 4,8 no Google com 290 avaliações'], 'sender_name' => 'João Vitor',
    ];

    public function test_prompt_includes_facts_sender_and_signals(): void
    {
        $prompt = ClaudeMessageWriter::userPrompt($this->ctx);

        $this->assertStringContainsString('Seu nome: João Vitor', $prompt);
        $this->assertStringContainsString('- nota 4,8 no Google com 290 avaliações', $prompt);
        $this->assertStringContainsString('- não tem site', $prompt);
        $this->assertStringContainsString('Variante: B', $prompt);
    }

    public function test_prompt_states_when_there_are_no_facts(): void
    {
        $prompt = ClaudeMessageWriter::userPrompt(['facts' => [], 'sender_name' => ''] + $this->ctx);

        $this->assertStringContainsString('(nenhum fato disponível', $prompt);
        $this->assertStringContainsString('Seu nome: (não informado', $prompt);
    }
}
