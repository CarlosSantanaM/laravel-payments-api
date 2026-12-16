<?php

use App\Models\Transaction;

function payload(array $overrides = []): array
{
    return array_merge([
        'payer_name' => 'Maria Silva',
        'payer_document' => '12345678900',
        'amount' => 150.50,
        'method' => 'pix',
        'description' => 'Pedido #1',
        'external_reference' => 'ORD-001',
    ], $overrides);
}

it('cria uma transação pendente', function () {
    $this->postJson('/api/transactions', payload())
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.amount', 150.5)
        ->assertJsonPath('data.method', 'pix');

    $this->assertDatabaseCount('transactions', 1);
});

it('ignora status enviado na criação', function () {
    $this->postJson('/api/transactions', payload(['status' => 'paid']))
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending');
});

it('valida os dados na criação', function (array $override, string $field) {
    $this->postJson('/api/transactions', payload($override))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'nome ausente' => [['payer_name' => ''], 'payer_name'],
    'valor zero' => [['amount' => 0], 'amount'],
    'método inválido' => [['method' => 'cheque'], 'method'],
]);

it('rejeita referência externa duplicada', function () {
    Transaction::factory()->create(['external_reference' => 'ORD-001']);

    $this->postJson('/api/transactions', payload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('external_reference');
});

it('exibe uma transação', function () {
    $transaction = Transaction::factory()->create();

    $this->getJson("/api/transactions/{$transaction->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $transaction->id);
});

it('retorna 404 em JSON para transação inexistente', function () {
    $this->get('/api/transactions/999')->assertNotFound()->assertJsonStructure(['message']);
});

it('atualiza uma transação pendente', function () {
    $transaction = Transaction::factory()->create();

    $this->putJson("/api/transactions/{$transaction->id}", ['payer_name' => 'João'])
        ->assertOk()
        ->assertJsonPath('data.payer_name', 'João');
});

it('não permite editar transação que não está pendente', function () {
    $transaction = Transaction::factory()->paid()->create();

    $this->putJson("/api/transactions/{$transaction->id}", ['payer_name' => 'João'])
        ->assertUnprocessable();
});

it('remove uma transação pendente', function () {
    $transaction = Transaction::factory()->create();

    $this->deleteJson("/api/transactions/{$transaction->id}")->assertNoContent();

    $this->assertModelMissing($transaction);
});

it('não permite remover transação paga', function () {
    $transaction = Transaction::factory()->paid()->create();

    $this->deleteJson("/api/transactions/{$transaction->id}")->assertUnprocessable();

    $this->assertModelExists($transaction);
});

it('lista com paginação e ordem decrescente', function () {
    Transaction::factory()->count(15)->create();

    $this->getJson('/api/transactions')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 15);

    $this->getJson('/api/transactions?per_page=5')->assertJsonCount(5, 'data');
});

it('filtra por status e método', function () {
    Transaction::factory()->count(2)->create(['method' => 'pix']);
    Transaction::factory()->paid()->create(['method' => 'boleto']);

    $this->getJson('/api/transactions?status=paid')->assertJsonCount(1, 'data');
    $this->getJson('/api/transactions?method=pix')->assertJsonCount(2, 'data');
    $this->getJson('/api/transactions?status=pending&method=boleto')->assertJsonCount(0, 'data');
});

it('rejeita filtros inválidos', function () {
    $this->getJson('/api/transactions?status=xyz')->assertUnprocessable();
    $this->getJson('/api/transactions?per_page=1000')->assertUnprocessable();
});
