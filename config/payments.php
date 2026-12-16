<?php

return [
    // Valor máximo aprovado pelo gateway simulado.
    'gateway_limit' => (float) env('PAYMENTS_GATEWAY_LIMIT', 50000),

    // Itens por página na listagem de transações.
    'per_page' => (int) env('PAYMENTS_PER_PAGE', 10),
];
