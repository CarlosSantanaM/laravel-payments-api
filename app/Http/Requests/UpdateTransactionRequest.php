<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransactionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'payer_name' => ['sometimes', 'required', 'string', 'max:255'],
            'payer_document' => ['nullable', 'string', 'max:20'],
            'amount' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'method' => ['sometimes', 'required', Rule::enum(PaymentMethod::class)],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
