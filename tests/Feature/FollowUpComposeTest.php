<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Services\Messages\FollowUpComposer;
use App\Services\Messages\FollowUpWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FollowUpComposeTest extends TestCase
{
    use RefreshDatabase;

    public array $contexts = [];

    private function fakeWriter(string $reply): void
    {
        $test = $this;
        $this->app->instance(FollowUpWriter::class, new class($reply, $test) implements FollowUpWriter
        {
            public function __construct(private string $reply, private $test) {}

            public function write(array $context): string
            {
                $this->test->contexts[] = $context;

                return $this->reply;
            }
        });
    }

    public function test_optout_line_is_stripped_from_context(): void
    {
        config(['prospect.sender_name' => 'João Vitor']);
        $this->fakeWriter('Oi de novo!');
        $lead = Lead::factory()->create(['message' => "Oi!\n\n".config('prospect.optout_line')]);

        app(FollowUpComposer::class)->compose($lead);

        $this->assertSame('Oi!', $this->contexts[0]['first_message']);
        $this->assertSame('João Vitor', $this->contexts[0]['sender_name']);
        $this->assertSame('petshop', $this->contexts[0]['niche']);
        $this->assertSame($lead->name, $this->contexts[0]['business_name']);
    }

    public function test_returns_trimmed_writer_text(): void
    {
        $this->fakeWriter('  Oi de novo!  ');

        $text = app(FollowUpComposer::class)->compose(Lead::factory()->create(['message' => 'Oi!']));

        $this->assertSame('Oi de novo!', $text);
    }
}
