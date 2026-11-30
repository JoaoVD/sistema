<?php

return [
    'sender_name' => env('PROSPECT_SENDER_NAME', ''),

    'daily_cap' => (int) env('PROSPECT_DAILY_CAP', 20),

    'optout_line' => 'Se preferir não receber mais mensagens minhas, é só responder SAIR.',

    // domínio => rótulo. Lista inicial: o dono deve conferir/completar.
    'third_party' => [
        'goomer.app' => 'Goomer',
        'anota.ai' => 'Anota AI',
        'cardapioweb.com' => 'Cardápio Web',
        'ifood.com.br' => 'iFood',
        'saipos.com' => 'Saipos',
        'simples.vet' => 'SimplesVet',
    ],

    'google_places_key' => env('GOOGLE_PLACES_API_KEY'),
];
