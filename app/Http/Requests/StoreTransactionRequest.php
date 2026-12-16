<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'payer_name' => ['required', 'string', 'max:255'],
            'payer_document' => ['nullable', 'string', 'max:20'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'description' => ['nullable', 'string', 'max:255'],
            'external_reference' => ['nullable', 'string', 'max:100', 'unique:transactions,external_reference'],
        ];
    }
}
