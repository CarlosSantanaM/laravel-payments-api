<?php

namespace App\Exceptions;

use App\Enums\TransactionStatus;
use RuntimeException;

class InvalidTransactionTransition extends RuntimeException
{
    public function __construct(TransactionStatus $from, TransactionStatus $to)
    {
        parent::__construct("Transição inválida: {$from->value} para {$to->value}.");
    }
}
