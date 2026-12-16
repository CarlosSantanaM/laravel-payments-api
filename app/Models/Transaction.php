<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Exceptions\InvalidTransactionTransition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'payer_name',
        'payer_document',
        'amount',
        'method',
        'description',
        'external_reference',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
            'status' => TransactionStatus::class,
            'processed_at' => 'datetime',
        ];
    }

    /**
     * Aplica os filtros opcionais da listagem.
     *
     * @param  array{status?: string, method?: string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['method'] ?? null, fn (Builder $q, string $method) => $q->where('method', $method));
    }

    public function isPending(): bool
    {
        return $this->status === TransactionStatus::Pending;
    }

    /**
     * Muda o status respeitando as transições permitidas.
     *
     * @throws InvalidTransactionTransition
     */
    public function transitionTo(TransactionStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw new InvalidTransactionTransition($this->status, $next);
        }

        $this->status = $next;

        if (in_array($next, [TransactionStatus::Paid, TransactionStatus::Failed], true)) {
            $this->processed_at = now();
        }

        $this->save();
    }
}
