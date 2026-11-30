<?php

namespace App\Enums;

enum LeadStatus: string
{
    case Novo = 'novo';
    case Enviado = 'enviado';
    case Respondeu = 'respondeu';
    case EmNegociacao = 'em_negociacao';
    case Fechado = 'fechado';
    case Perdido = 'perdido';
    case NaoContatar = 'nao_contatar';
}
