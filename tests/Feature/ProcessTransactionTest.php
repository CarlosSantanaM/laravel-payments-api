<?php

use App\Enums\TransactionStatus;
use App\Jobs\ProcessTransactionJob;
use App\Models\Transaction;
use Illuminate\Support\Facades\Queue;

it('coloca a transação em processamento e despacha o job', function () {
    Queue::fake();
    $transaction = Transaction::factory()->create();

    $this->postJson("/api/transactions/{$transaction->id}/process")
        ->assertAccepted()
        ->assertJsonPath('data.status', 'processing');

    Queue::assertPushed(ProcessTransactionJob::class);
});

it('não processa transação que não está pendente', function () {
    Queue::fake();
    $transaction = Transaction::factory()->paid()->create();

    $this->postJson("/api/transactions/{$transaction->id}/process")->assertUnprocessable();

    Queue::assertNothingPushed();
});

it('marca como paga ao executar o job', function () {
    $transaction = Transaction::factory()->processing()->create(['amount' => 100]);

    dispatch_sync(new ProcessTransactionJob($transaction));

    $transaction->refresh();
    expect($transaction->status)->toBe(TransactionStatus::Paid)
        ->and($transaction->processed_at)->not->toBeNull();
});

it('marca como falha quando o gateway recusa', function () {
    $transaction = Transaction::factory()->processing()->create(['amount' => 60000]);

    dispatch_sync(new ProcessTransactionJob($transaction));

    expect($transaction->refresh()->status)->toBe(TransactionStatus::Failed);
});

it('ignora transação que já foi processada', function () {
    $transaction = Transaction::factory()->failed()->create();
    $processedAt = $transaction->processed_at;

    dispatch_sync(new ProcessTransactionJob($transaction));

    expect($transaction->refresh()->status)->toBe(TransactionStatus::Failed)
        ->and($transaction->processed_at->equalTo($processedAt))->toBeTrue();
});

it('marca como falha quando o job esgota as tentativas', function () {
    $transaction = Transaction::factory()->processing()->create();

    (new ProcessTransactionJob($transaction))->failed(new RuntimeException('timeout'));

    expect($transaction->refresh()->status)->toBe(TransactionStatus::Failed);
});
