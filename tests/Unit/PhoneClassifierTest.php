<?php

namespace Tests\Unit;

use App\Enums\PhoneType;
use App\Services\PhoneClassifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneClassifierTest extends TestCase
{
    public static function cases(): array
    {
        return [
            'celular formatado' => ['(16) 99123-4567', PhoneType::Celular, '5516991234567'],
            'celular com +55' => ['+55 16 99123-4567', PhoneType::Celular, '5516991234567'],
            'celular com zero de tronco' => ['016 99123-4567', PhoneType::Celular, '5516991234567'],
            'fixo com +55' => ['+55 16 3610-1234', PhoneType::Fixo, '551636101234'],
            'fixo simples' => ['(16) 3610-1234', PhoneType::Fixo, '551636101234'],
            '0800' => ['0800 123 4567', PhoneType::Fixo, null],
            '4004' => ['4004-1234', PhoneType::Fixo, null],
            'nulo' => [null, PhoneType::Nenhum, null],
            'vazio' => ['', PhoneType::Nenhum, null],
            'curto' => ['123', PhoneType::Nenhum, null],
        ];
    }

    #[DataProvider('cases')]
    public function test_classify(?string $raw, PhoneType $type, ?string $e164): void
    {
        $r = (new PhoneClassifier)->classify($raw);

        $this->assertSame($type, $r['type']);
        $this->assertSame($e164, $r['e164']);
    }
}
