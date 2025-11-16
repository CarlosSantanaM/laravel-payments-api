<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Jobs\ProcessTransactionJob;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TransactionController extends Controller
{
     /**
     * Lista as transações (com filtro por status/método e paginação).
     */
    public function index(Request $request)
    {
        $query = Transaction::query();

        if ($request->has('status')){
            $query->where('status', $request->get('status'));
        }

        if ($request->has('method')) {
            $query->where('method', $request->get('method'));
        }

        $transactions = $query
        ->orderByDesc('created_at')
        ->paginate(10);

        return response()->json($transactions);
    }

    /**
    * Retorna uma transação específica.
    */
    public function show(Transaction $transaction)
    {
        return response()->json($transaction);
    }

    /**
     * Cria uma nova transação.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'payer_name' => 'required|string|max:255',
            'payer_document' => 'nullable|string|max:20',
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:pix,boleto,credit_card,debit_card',
            'description' => 'nullable|string|max:255',
            'external_reference' => 'nullable|string|max:100|unique:transactions,external_reference',
        ]);

        $transaction = Transaction::create($data);

        // recarrega do banco para pegar o status = 'pending'
        $transaction->refresh();

        return response()->json($transaction, Response::HTTP_CREATED);
    }



    /**
     * Atualiza dados de uma transação.
     * (não usamos aqui para mudar status/processed_at)
     */
    public function update(Request $request, Transaction $transaction)
    {
        $data = $request->validate([
            'payer_name' => 'sometimes|required|string|max:255',
            'payer_document' => 'nullable|string|max:20',
            'amount' => 'sometimes|required|numeric|min:0.01',
            'method' => 'sometimes|required|in:pix,boleto,credit_card,debit_card',
            'description' => 'nullable|string|max:255',
        ]);

        $transaction->update($data);

        return response()->json($transaction);
    }

    /**
     * Remove uma transação.
     */
    public function destroy(Transaction $transaction)
    {
        $transaction->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * Envia a transação para processamento (fila/job).
     */
    public function process(Transaction $transaction)
    {
        if($transaction->status !== 'pending') {
            return response()->json([
                'message' => 'Só é possível processar transações pendentes.'
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $transaction->update(['status' => 'processing']);

        //Dispara o Job que simula o processamento
        ProcessTransactionJob::dispatch($transaction);

        return response()->json([
            'message' => 'Transação enviada para processamento.',
            'transaction' => $transaction,
        ]);

    }
}
