<?php

namespace App\Enums;

enum PhoneType: string
{
    case Celular = 'celular';
    case Fixo = 'fixo';
    case Nenhum = 'nenhum';
}
