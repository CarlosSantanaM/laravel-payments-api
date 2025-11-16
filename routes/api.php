<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransactionController;

// Rotas de listagem e visualização
Route::get('/transactions', [TransactionController::class, 'index']);
Route::get('/transactions/{transaction}', [TransactionController::class, 'show']);

// Rotas de criação e atualização
Route::post('/transactions', [TransactionController::class, 'store']);
Route::put('/transactions/{transaction}', [TransactionController::class, 'update']);

// Rotas de exclusão
Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy']);

// Rota de processamento (job)
Route::post('/transactions/{transaction}/process', [TransactionController::class, 'process']);
