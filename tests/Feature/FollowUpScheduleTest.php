<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Models\BlockedPhone;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FollowUpScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function at(string $when): Carbon
    {
        return Carbon::parse($when, 'America/Sao_Paulo');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo($this->at('2026-11-30 08:00'));
    }

    public function test_messages_sent_today_counts_first_and_followups(): void
    {
        Lead::factory()->count(2)->create(['status' => LeadStatus::Enviado, 'sent_at' => $this->at('2026-11-30 07:00')]);
        Lead::factory()->create(['status' => LeadStatus::Enviado, 'sent_at' => $this->at('2026-11-25 10:00'), 'followup_sent_at' => $this->at('2026-11-30 07:30')]);
        Lead::factory()->create(['status' => LeadStatus::Enviado, 'sent_at' => $this->at('2026-11-29 20:00')]);

        $this->assertSame(3, Lead::messagesSentToday());
    }

    public function test_followup_due_uses_calendar_days(): void
    {
        $due = Lead::factory()->create(['status' => LeadStatus::Enviado, 'sent_at' => $this->at('2026-11-27 23:00')]);
        Lead::factory()->create(['status' => LeadStatus::Enviado, 'sent_at' => $this->at('2026-11-28 00:30')]);
        Lead::factory()->create(['status' => LeadStatus::Enviado, 'sent_at' => $this->at('2026-11-20 10:00'), 'followup_sent_at' => $this->at('2026-11-25 10:00')]);
        Lead::factory()->create(['status' => LeadStatus::Respondeu, 'sent_at' => $this->at('2026-11-20 10:00')]);

        $this->assertSame([$due->id], Lead::followUpDue()->pluck('id')->all());
    }

    public function test_suggest_lost_after_four_days(): void
    {
        $lost = Lead::factory()->create(['status' => LeadStatus::Enviado, 'sent_at' => $this->at('2026-11-20 10:00'), 'followup_sent_at' => $this->at('2026-11-26 21:00')]);
        Lead::factory()->create(['status' => LeadStatus::Enviado, 'sent_at' => $this->at('2026-11-20 10:00'), 'followup_sent_at' => $this->at('2026-11-27 09:00')]);

        $this->assertSame([$lost->id], Lead::suggestLost()->pluck('id')->all());
    }

    public function test_ready_to_send_excludes_blocked_and_orders_by_score(): void
    {
        Lead::factory()->create(['score' => 30, 'message' => 'x']);
        Lead::factory()->create(['score' => 80, 'message' => 'x']);
        $blocked = Lead::factory()->create(['score' => 50, 'message' => 'x']);
        BlockedPhone::create(['phone_e164' => $blocked->phone_e164]);
        Lead::factory()->create(['score' => 90, 'message' => null]);

        $this->assertSame([80, 30], Lead::readyToSend()->pluck('score')->all());
    }

    public function test_followup_due_excludes_leads_without_whatsapp_or_blocked(): void
    {
        $ok = Lead::factory()->create(['status' => LeadStatus::Enviado, 'sent_at' => $this->at('2026-11-25 10:00')]);
        Lead::factory()->create(['status' => LeadStatus::Enviado, 'sent_at' => $this->at('2026-11-25 10:00'),
            'phone_type' => \App\Enums\PhoneType::Fixo, 'phone_e164' => '551636101234']);
        Lead::factory()->create(['status' => LeadStatus::Enviado, 'sent_at' => $this->at('2026-11-25 10:00'),
            'phone_type' => \App\Enums\PhoneType::Nenhum, 'phone_e164' => null]);
        $blocked = Lead::factory()->create(['status' => LeadStatus::Enviado, 'sent_at' => $this->at('2026-11-25 10:00')]);
        BlockedPhone::create(['phone_e164' => $blocked->phone_e164]);

        $this->assertSame([$ok->id], Lead::followUpDue()->pluck('id')->all());
    }
}
