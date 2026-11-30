<?php

namespace Tests\Feature;

use App\Services\SiteAuditor;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SiteAuditorTest extends TestCase
{
    public function test_healthy_site_reports_signals(): void
    {
        Http::fake(['petfeliz.com.br/*' => Http::response(
            '<html><head><meta name="viewport" content="width=device-width"></head>'
            .'<body><a href="https://goomer.app/x">Cardápio</a><footer>© 2019 Pet Feliz</footer></body></html>'
        )]);

        $a = app(SiteAuditor::class)->audit('https://petfeliz.com.br/');

        $this->assertTrue($a['has_site']);
        $this->assertTrue($a['reachable']);
        $this->assertTrue($a['https']);
        $this->assertTrue($a['mobile_viewport']);
        $this->assertSame(2019, $a['copyright_year']);
        $this->assertSame(['Goomer'], $a['third_party']);
        $this->assertNull($a['error']);
    }

    public function test_connection_error_marks_unreachable(): void
    {
        Http::fake(['*' => fn () => throw new ConnectionException('timeout')]);

        $a = app(SiteAuditor::class)->audit('http://fora.com.br');

        $this->assertTrue($a['has_site']);
        $this->assertFalse($a['reachable']);
        $this->assertNotNull($a['error']);
    }

    public function test_http_error_marks_unreachable(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        $a = app(SiteAuditor::class)->audit('https://quebrado.com.br');

        $this->assertFalse($a['reachable']);
    }

    public function test_instagram_link_is_not_a_site(): void
    {
        Http::fake();

        $a = app(SiteAuditor::class)->audit('https://www.instagram.com/petx');

        $this->assertFalse($a['has_site']);
        $this->assertSame('https://www.instagram.com/petx', $a['social']);
        Http::assertNothingSent();
    }

    public function test_null_url_has_no_site(): void
    {
        $a = app(SiteAuditor::class)->audit(null);

        $this->assertFalse($a['has_site']);
        $this->assertFalse($a['reachable']);
    }

    public function test_third_party_detected_in_url_itself(): void
    {
        Http::fake(['*' => Http::response('<html></html>')]);

        $a = app(SiteAuditor::class)->audit('https://www.anota.ai/cantina');

        $this->assertSame(['Anota AI'], $a['third_party']);
    }
}
