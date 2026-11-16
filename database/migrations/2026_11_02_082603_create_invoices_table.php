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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();

            $table->string('financial_year', 7);          // 2026-27
            $table->unsignedInteger('sequence');           // 1, 2, 3...
            $table->string('invoice_number', 30);          // INV/2026-27/0001

            $table->date('invoice_date');
            $table->date('due_date')->nullable();

            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);

            $table->string('status', 10)->default('pending'); // pending, partial, paid
            $table->text('notes')->nullable();
            $table->string('public_token', 40)->unique();     // QR page ke liye

            $table->timestamps();

            $table->unique(['user_id', 'financial_year', 'sequence'], 'invoices_user_fy_seq_unique');
            $table->unique(['user_id', 'invoice_number'], 'invoices_user_number_unique');
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
