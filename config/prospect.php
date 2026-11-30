<?php

return [
    'daily_cap' => (int) env('PROSPECT_DAILY_CAP', 20),

    'optout_line' => 'Se preferir não receber mais mensagens minhas, é só responder SAIR.',

    // domínio => rótulo (preenchido na Task 4)
    'third_party' => [],

    'google_places_key' => env('GOOGLE_PLACES_API_KEY'),
];
