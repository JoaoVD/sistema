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

    public function test_waf_block_is_unverified_not_unreachable_signal(): void
    {
        Http::fake(['*' => Http::response('blocked', 403)]);

        $a = app(SiteAuditor::class)->audit('https://protegido.com.br');

        $this->assertTrue($a['unverified']);
        $this->assertFalse($a['reachable']);
    }

    public function test_ssl_error_is_unverified(): void
    {
        Http::fake(['*' => fn () => throw new ConnectionException('cURL error 60: SSL certificate problem')]);

        $a = app(SiteAuditor::class)->audit('https://ssl.com.br');

        $this->assertTrue($a['unverified']);
    }

    public function test_dns_failure_is_verified_unreachable(): void
    {
        Http::fake(['*' => fn () => throw new ConnectionException('cURL error 6: Could not resolve host')]);

        $a = app(SiteAuditor::class)->audit('https://sumiu.com.br');

        $this->assertFalse($a['unverified']);
        $this->assertFalse($a['reachable']);
    }

    public function test_extracts_title_and_description(): void
    {
        Http::fake(['*' => Http::response(
            '<html><head><title> Pet Feliz | Banho &amp; Tosa em Ribeirão </title>'
            .'<meta name="description" content="Cuidamos do seu pet com carinho desde 2010."></head></html>'
        )]);

        $a = app(SiteAuditor::class)->audit('https://petfeliz.com.br');

        $this->assertSame('Pet Feliz | Banho & Tosa em Ribeirão', $a['site_title']);
        $this->assertSame('Cuidamos do seu pet com carinho desde 2010.', $a['site_description']);
    }

    public function test_long_description_is_truncated(): void
    {
        Http::fake(['*' => Http::response('<meta name="description" content="'.str_repeat('a', 400).'">')]);

        $a = app(SiteAuditor::class)->audit('https://x.com.br');

        $this->assertSame(160, mb_strlen($a['site_description']));
    }
}
