<?php

namespace Database\Seeders;

use App\Models\Transaction;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Transaction::factory()->count(10)->create();
        Transaction::factory()->count(5)->processing()->create();
        Transaction::factory()->count(10)->paid()->create();
        Transaction::factory()->count(3)->failed()->create();
    }
}
