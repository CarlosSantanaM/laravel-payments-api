<?php

namespace App\Http\Resources;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Transaction */
class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payer_name' => $this->payer_name,
            'payer_document' => $this->payer_document,
            'amount' => (float) $this->amount,
            'method' => $this->method,
            'status' => $this->status,
            'description' => $this->description,
            'external_reference' => $this->external_reference,
            'processed_at' => $this->processed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
