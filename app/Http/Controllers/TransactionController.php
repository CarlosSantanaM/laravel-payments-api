<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Exceptions\InvalidTransactionTransition;
use App\Http\Requests\ListTransactionsRequest;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Jobs\ProcessTransactionJob;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TransactionController extends Controller
{
    public function index(ListTransactionsRequest $request): AnonymousResourceCollection
    {
        $transactions = Transaction::query()
            ->filter($request->safe()->only(['status', 'method']))
            ->latest()
            ->latest('id')
            ->paginate($request->integer('per_page', config('payments.per_page')));

        return TransactionResource::collection($transactions);
    }

    public function show(Transaction $transaction): TransactionResource
    {
        return new TransactionResource($transaction);
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $transaction = Transaction::create($request->validated())->refresh();

        return (new TransactionResource($transaction))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): TransactionResource|JsonResponse
    {
        if (! $transaction->isPending()) {
            return $this->onlyPending('editadas');
        }

        $transaction->update($request->validated());

        return new TransactionResource($transaction);
    }

    public function destroy(Transaction $transaction): Response|JsonResponse
    {
        if (! $transaction->isPending()) {
            return $this->onlyPending('removidas');
        }

        $transaction->delete();

        return response()->noContent();
    }

    public function process(Transaction $transaction): JsonResponse
    {
        try {
            $transaction->transitionTo(TransactionStatus::Processing);
        } catch (InvalidTransactionTransition) {
            return $this->onlyPending('processadas');
        }

        ProcessTransactionJob::dispatch($transaction);

        return response()->json([
            'message' => 'Transação enviada para processamento.',
            'data' => new TransactionResource($transaction),
        ], Response::HTTP_ACCEPTED);
    }

    private function onlyPending(string $action): JsonResponse
    {
        return response()->json([
            'message' => "Só podem ser {$action} transações pendentes.",
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
