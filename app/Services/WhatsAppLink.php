<?php

namespace App\Services;

class WhatsAppLink
{
    public static function for(string $e164, string $text): string
    {
        return 'https://web.whatsapp.com/send?phone='.rawurlencode($e164).'&text='.rawurlencode($text);
    }
}
