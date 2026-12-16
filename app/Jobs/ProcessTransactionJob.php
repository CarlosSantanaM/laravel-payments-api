<?php

namespace App\Jobs;

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Services\PaymentGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessTransactionJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [5, 30];

    public function __construct(public Transaction $transaction) {}

    public function handle(PaymentGateway $gateway): void
    {
        $transaction = $this->transaction->fresh();

        // Evita reprocessar caso o job seja entregue mais de uma vez.
        if ($transaction === null || $transaction->status !== TransactionStatus::Processing) {
            return;
        }

        $approved = $gateway->charge($transaction);

        $transaction->transitionTo($approved ? TransactionStatus::Paid : TransactionStatus::Failed);

        Log::info('Transação processada.', [
            'transaction_id' => $transaction->id,
            'status' => $transaction->status->value,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        $transaction = $this->transaction->fresh();

        if ($transaction?->status === TransactionStatus::Processing) {
            $transaction->transitionTo(TransactionStatus::Failed);
        }

        Log::error('Falha ao processar transação.', [
            'transaction_id' => $this->transaction->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
