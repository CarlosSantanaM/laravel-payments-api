<?php

use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::apiResource('transactions', TransactionController::class);
Route::post('transactions/{transaction}/process', [TransactionController::class, 'process']);
