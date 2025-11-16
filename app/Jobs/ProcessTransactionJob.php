<?php

namespace App\Jobs;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;


class ProcessTransactionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Transaction $transaction;

    /**
     * Create a new job instance.
     */
    public function __construct(Transaction $transaction)
    {
        $this->transaction = $transaction;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Simula tempo de processamento, ex: integração com gateway de pagamento
        sleep(2);

        $this->transaction->status = "paid";
        $this->transaction->processed_at = now();
        $this->transaction->save();

        Log::info('Transaction processed successfully.', [
            'transaction_id' => $this->transaction->id,
            'status' => $this->transaction->status,
        ]);
    }
}
