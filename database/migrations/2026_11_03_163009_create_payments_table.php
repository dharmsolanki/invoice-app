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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();

            $table->decimal('amount', 12, 2);
            $table->date('paid_on');
            $table->string('method', 20);                 // upi, bank_transfer, cash, cheque, other
            $table->string('reference', 40)->nullable();  // UTR ya cheque number
            $table->string('notes', 500)->nullable();

            $table->timestamp('voided_at')->nullable();
            $table->timestamps();

            $table->index(['invoice_id', 'reference']);
            $table->index(['user_id', 'paid_on']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
