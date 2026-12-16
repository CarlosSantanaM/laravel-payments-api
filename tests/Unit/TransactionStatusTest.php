<?php

use App\Enums\TransactionStatus;
use App\Exceptions\InvalidTransactionTransition;
use App\Models\Transaction;

it('permite apenas as transições previstas', function (TransactionStatus $from, TransactionStatus $to, bool $allowed) {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with([
    [TransactionStatus::Pending, TransactionStatus::Processing, true],
    [TransactionStatus::Pending, TransactionStatus::Paid, false],
    [TransactionStatus::Processing, TransactionStatus::Paid, true],
    [TransactionStatus::Processing, TransactionStatus::Failed, true],
    [TransactionStatus::Paid, TransactionStatus::Pending, false],
    [TransactionStatus::Failed, TransactionStatus::Processing, false],
]);

it('lança exceção em transição inválida', function () {
    $transaction = Transaction::factory()->paid()->create();

    $transaction->transitionTo(TransactionStatus::Pending);
})->throws(InvalidTransactionTransition::class);
