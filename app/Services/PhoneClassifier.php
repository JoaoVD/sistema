<?php

namespace App\Services;

use App\Enums\PhoneType;

class PhoneClassifier
{
    private const SPECIAL_PREFIXES = ['0800', '0300', '4004', '3003'];

    /**
     * @return array{type: PhoneType, e164: ?string}
     */
    public function classify(?string $raw): array
    {
        $digits = preg_replace('/\D/', '', (string) $raw);

        foreach (self::SPECIAL_PREFIXES as $prefix) {
            if (str_starts_with($digits, $prefix)) {
                return ['type' => PhoneType::Fixo, 'e164' => null];
            }
        }

        if (in_array(strlen($digits), [12, 13], true) && str_starts_with($digits, '55')) {
            $digits = substr($digits, 2);
        }

        if (in_array(strlen($digits), [11, 12], true) && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) === 11 && $digits[2] === '9') {
            return ['type' => PhoneType::Celular, 'e164' => '55'.$digits];
        }

        if (strlen($digits) === 10) {
            return ['type' => PhoneType::Fixo, 'e164' => '55'.$digits];
        }

        return ['type' => PhoneType::Nenhum, 'e164' => null];
    }
}
