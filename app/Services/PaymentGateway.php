<?php

namespace App\Services;

use App\Models\Transaction;

/**
 * Gateway simulado: aprova qualquer cobrança até o limite configurado.
 */
class PaymentGateway
{
    public function charge(Transaction $transaction): bool
    {
        return (float) $transaction->amount <= config('payments.gateway_limit');
    }
}
