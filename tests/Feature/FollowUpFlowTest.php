<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Models\BlockedPhone;
use App\Models\Lead;
use App\Services\Messages\FollowUpWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class FollowUpFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->writer('Oi de novo! Tudo certo se não for o momento.');
    }

    private function writer(string|\Throwable $reply): void
    {
        $this->app->instance(FollowUpWriter::class, new class($reply) implements FollowUpWriter
        {
            public function __construct(private string|\Throwable $reply) {}

            public function write(array $context): string
            {
                if ($this->reply instanceof \Throwable) {
                    throw $this->reply;
                }

                return $this->reply;
            }
        });
    }

    private function dueLead(array $attrs = []): Lead
    {
        return Lead::factory()->create(array_merge([
            'status' => LeadStatus::Enviado, 'sent_at' => now()->subDays(5), 'message' => 'Oi!',
        ], $attrs));
    }

    public function test_generate_stores_followup(): void
    {
        $lead = $this->dueLead();

        $this->from('/hoje')->post("/leads/{$lead->id}/followup/generate")->assertRedirect('/hoje');

        $this->assertSame('Oi de novo! Tudo certo se não for o momento.', $lead->refresh()->followup_message);
    }

    public function test_generate_rejects_lead_not_due(): void
    {
        $lead = $this->dueLead(['sent_at' => now()->subDay()]);

        $this->post("/leads/{$lead->id}/followup/generate")->assertStatus(422);
    }

    public function test_generate_failure_shows_error(): void
    {
        $this->writer(new RuntimeException('API fora do ar'));
        $lead = $this->dueLead();

        $this->from('/hoje')->post("/leads/{$lead->id}/followup/generate")
            ->assertRedirect('/hoje')
            ->assertSessionHasErrors('followup');

        $this->assertNull($lead->refresh()->followup_message);
    }

    public function test_send_followup_redirects_and_marks(): void
    {
        $lead = $this->dueLead(['followup_message' => 'Oi de novo & tal']);

        $this->post("/leads/{$lead->id}/followup/send")
            ->assertRedirectContains('https://web.whatsapp.com/send?phone='.$lead->phone_e164);

        $this->assertNotNull($lead->refresh()->followup_sent_at);
        $this->assertSame(LeadStatus::Enviado, $lead->status);
    }

    public function test_send_refused_after_lead_responded(): void
    {
        $lead = $this->dueLead(['followup_message' => 'x', 'status' => LeadStatus::Respondeu]);

        $this->from('/hoje')->post("/leads/{$lead->id}/followup/send")->assertSessionHasErrors('followup');

        $this->assertNull($lead->refresh()->followup_sent_at);
    }

    public function test_send_refused_when_already_sent(): void
    {
        $lead = $this->dueLead(['followup_message' => 'x']);
        $this->post("/leads/{$lead->id}/followup/send");
        $first = $lead->refresh()->followup_sent_at;
        $this->travel(1)->minutes();

        $this->from('/hoje')->post("/leads/{$lead->id}/followup/send")->assertSessionHasErrors('followup');
        $this->assertTrue($lead->refresh()->followup_sent_at->equalTo($first));
    }

    public function test_send_refused_for_blocked_phone(): void
    {
        $lead = $this->dueLead(['followup_message' => 'x']);
        BlockedPhone::create(['phone_e164' => $lead->phone_e164]);

        $this->post("/leads/{$lead->id}/followup/send")->assertStatus(422);
    }

    public function test_send_refused_at_mixed_cap(): void
    {
        Lead::factory()->count(12)->create(['status' => LeadStatus::Enviado, 'sent_at' => now()]);
        Lead::factory()->count(8)->create(['status' => LeadStatus::Enviado, 'sent_at' => now()->subDays(9), 'followup_sent_at' => now()]);
        $lead = $this->dueLead(['followup_message' => 'x']);

        $this->from('/hoje')->post("/leads/{$lead->id}/followup/send")->assertSessionHasErrors('followup');

        $this->assertNull($lead->refresh()->followup_sent_at);
    }

    public function test_followup_can_be_edited(): void
    {
        $lead = $this->dueLead(['followup_message' => 'antigo']);

        $this->patch("/leads/{$lead->id}/followup", ['followup_message' => 'novo texto'])->assertRedirect();

        $this->assertSame('novo texto', $lead->refresh()->followup_message);
    }
}
