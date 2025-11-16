<?php

namespace App\Models;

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
        'status',
        'description',
        'external_reference',
        'processed_at',
    ];

    protected $casts = [
    'amount' => 'decimal:2',
    'processed_at' => 'datetime',
    ];
}
