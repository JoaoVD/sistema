<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TodayPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_today(): void
    {
        $this->get('/')->assertRedirect('/hoje');
    }

    public function test_blocks_appear_in_order(): void
    {
        $this->get('/hoje')->assertOk()->assertSeeInOrder(['Responderam', 'Acompanhamentos de hoje', 'Novos para enviar']);
    }

    public function test_shows_responded_block(): void
    {
        Lead::factory()->create(['name' => 'Cantina Respondeu', 'status' => LeadStatus::Respondeu]);

        $this->get('/hoje')->assertSee('Cantina Respondeu');
    }

    public function test_followup_block_shows_generate_or_send(): void
    {
        Lead::factory()->create(['name' => 'Pet Sem Segunda', 'status' => LeadStatus::Enviado, 'sent_at' => now()->subDays(4), 'message' => 'Oi']);
        Lead::factory()->create(['name' => 'Pet Com Segunda', 'status' => LeadStatus::Enviado, 'sent_at' => now()->subDays(4), 'message' => 'Oi', 'followup_message' => 'Oi de novo, sem pressa!']);

        $this->get('/hoje')
            ->assertSeeInOrder(['Pet Sem Segunda', 'Gerar 2ª mensagem'])
            ->assertSee('Oi de novo, sem pressa!')
            ->assertSee('Enviar acompanhamento');
    }

    public function test_suggest_lost_shown(): void
    {
        Lead::factory()->create(['name' => 'Bar Sumido', 'status' => LeadStatus::Enviado, 'sent_at' => now()->subDays(10), 'followup_sent_at' => now()->subDays(5)]);

        $this->get('/hoje')->assertSee('Bar Sumido')->assertSee('marcar como perdido?');
    }

    public function test_new_block_limited_by_remaining_cap(): void
    {
        Lead::factory()->count(18)->create(['status' => LeadStatus::Enviado, 'sent_at' => now()]);
        foreach ([10, 20, 30, 40, 50] as $score) {
            Lead::factory()->create(['name' => "Novo {$score}", 'score' => $score, 'message' => 'Oi']);
        }

        $this->get('/hoje')
            ->assertSee('Mensagens hoje: 18/20')
            ->assertSee('Novo 50')->assertSee('Novo 40')
            ->assertDontSee('Novo 30')->assertDontSee('Novo 10');
    }

    public function test_cap_reached_message(): void
    {
        Lead::factory()->count(20)->create(['status' => LeadStatus::Enviado, 'sent_at' => now()]);
        Lead::factory()->create(['name' => 'Novo Pronto', 'message' => 'Oi']);

        $this->get('/hoje')->assertSee('Limite de hoje atingido')->assertDontSee('Novo Pronto');
    }

    public function test_empty_blocks_show_hint(): void
    {
        $this->get('/hoje')->assertSee('Ninguém respondeu ainda');
    }
}
