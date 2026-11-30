<?php

namespace Tests\Unit;

use App\Services\WhatsAppLink;
use PHPUnit\Framework\TestCase;

class WhatsAppLinkTest extends TestCase
{
    public function test_text_survives_encoding(): void
    {
        $text = "Olá, João & cia!\nTudo bem? #pet 100% ção";
        $link = WhatsAppLink::for('5516991234567', $text);

        $this->assertStringStartsWith('https://web.whatsapp.com/send?phone=5516991234567&text=', $link);
        parse_str(parse_url($link, PHP_URL_QUERY), $q);
        $this->assertSame($text, $q['text']);
        $this->assertSame('5516991234567', $q['phone']);
        $this->assertStringNotContainsString('#', $link);
    }
}
