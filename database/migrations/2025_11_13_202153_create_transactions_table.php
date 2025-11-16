<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();

            $table->string('payer_name');
            $table->string('payer_document')->nullable();
            $table->decimal('amount', 10, 2);

            $table->enum('method', ['pix', 'boleto', 'credit_card', 'debit_card']);
            $table->enum('status', ['pending', 'processing', 'paid', 'failed'])->default('pending');

            $table->string('description')->nullable();
            $table->string('external_reference')->nullable()->unique();

            $table->timestamp('processed_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
