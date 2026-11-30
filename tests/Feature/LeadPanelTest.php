<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\PhoneType;
use App\Models\BlockedPhone;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadPanelTest extends TestCase
{
    use RefreshDatabase;

    private function readyLead(array $attrs = []): Lead
    {
        return Lead::factory()->create(array_merge(['message' => "Olá!\nTeste & cia", 'variant' => 'A'], $attrs));
    }

    public function test_send_marks_lead_and_redirects_to_whatsapp(): void
    {
        $lead = $this->readyLead();

        $response = $this->post("/leads/{$lead->id}/send");

        $response->assertRedirectContains('https://web.whatsapp.com/send?phone='.$lead->phone_e164);
        $lead->refresh();
        $this->assertSame(LeadStatus::Enviado, $lead->status);
        $this->assertNotNull($lead->sent_at);
        $this->assertNotNull($lead->status_changed_at);
    }

    public function test_send_blocked_after_daily_cap(): void
    {
        Lead::factory()->count(20)->create(['status' => LeadStatus::Enviado, 'sent_at' => now()]);
        $lead = $this->readyLead();

        $this->from('/leads')->post("/leads/{$lead->id}/send")
            ->assertRedirect('/leads')
            ->assertSessionHasErrors('send');

        $this->assertSame(LeadStatus::Novo, $lead->refresh()->status);
        $this->assertNull($lead->sent_at);
    }

    public function test_double_send_does_not_change_twice(): void
    {
        $lead = $this->readyLead();
        $this->post("/leads/{$lead->id}/send");
        $firstSentAt = $lead->refresh()->sent_at;
        $this->travel(5)->minutes();

        $this->from('/leads')->post("/leads/{$lead->id}/send")->assertSessionHasErrors('send');

        $this->assertTrue($lead->refresh()->sent_at->equalTo($firstSentAt));
    }

    public function test_send_rejected_for_landline(): void
    {
        $lead = $this->readyLead(['phone_type' => PhoneType::Fixo]);

        $this->post("/leads/{$lead->id}/send")->assertStatus(422);
    }

    public function test_send_rejected_without_message(): void
    {
        $lead = Lead::factory()->create(['message' => null]);

        $this->post("/leads/{$lead->id}/send")->assertStatus(422);
    }

    public function test_send_rejected_for_blocked_phone(): void
    {
        $lead = $this->readyLead();
        BlockedPhone::create(['phone_e164' => $lead->phone_e164]);

        $this->post("/leads/{$lead->id}/send")->assertStatus(422);
    }

    public function test_nao_contatar_blocks_phone(): void
    {
        $lead = $this->readyLead();

        $this->patch("/leads/{$lead->id}/status", ['status' => 'nao_contatar'])->assertRedirect();

        $this->assertSame(LeadStatus::NaoContatar, $lead->refresh()->status);
        $this->assertTrue(BlockedPhone::where('phone_e164', $lead->phone_e164)->exists());
    }

    public function test_status_rejects_unknown_value(): void
    {
        $lead = $this->readyLead();

        $this->patch("/leads/{$lead->id}/status", ['status' => 'xyz'])->assertSessionHasErrors('status');
    }

    public function test_message_can_be_edited(): void
    {
        $lead = $this->readyLead();

        $this->patch("/leads/{$lead->id}/message", ['message' => 'Novo texto'])->assertRedirect();

        $this->assertSame('Novo texto', $lead->refresh()->message);
    }

    public function test_index_filters_by_channel(): void
    {
        Lead::factory()->create(['name' => 'Pet Celular', 'phone_type' => PhoneType::Celular]);
        Lead::factory()->create(['name' => 'Cantina Fixo', 'phone_type' => PhoneType::Fixo]);
        Lead::factory()->create(['name' => 'Bar Sem Fone', 'phone_type' => PhoneType::Nenhum, 'phone_e164' => null]);

        $this->get('/leads?channel=sem_whatsapp')
            ->assertOk()
            ->assertSee('Cantina Fixo')
            ->assertSee('Bar Sem Fone')
            ->assertDontSee('Pet Celular');
    }

    public function test_index_shows_daily_counter(): void
    {
        Lead::factory()->count(3)->create(['status' => LeadStatus::Enviado, 'sent_at' => now()]);

        $this->get('/leads')->assertOk()->assertSee('Enviados hoje: 3/20');
    }

    public function test_root_redirects_to_leads(): void
    {
        $this->get('/')->assertRedirect('/leads');
    }

    public function test_send_cap_counts_followups(): void
    {
        Lead::factory()->count(15)->create(['status' => LeadStatus::Enviado, 'sent_at' => now()]);
        Lead::factory()->count(5)->create(['status' => LeadStatus::Enviado, 'sent_at' => now()->subDays(5), 'followup_sent_at' => now()]);
        $lead = $this->readyLead();

        $this->from('/leads')->post("/leads/{$lead->id}/send")->assertSessionHasErrors('send');
        $this->assertSame(LeadStatus::Novo, $lead->refresh()->status);
    }

    public function test_manual_enviado_sets_sent_at(): void
    {
        $lead = $this->readyLead();

        $this->patch("/leads/{$lead->id}/status", ['status' => 'enviado']);
        $first = $lead->refresh()->sent_at;
        $this->assertNotNull($first);

        $this->travel(2)->hours();
        $this->patch("/leads/{$lead->id}/status", ['status' => 'enviado']);
        $this->assertTrue($lead->refresh()->sent_at->equalTo($first));
    }
}
