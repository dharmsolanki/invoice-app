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
        Schema::create('payment_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();

            $table->decimal('amount', 12, 2);
            $table->string('utr', 40)->nullable();          // optional: customer na de to khali
            $table->string('payer_name', 80)->nullable();   // optional

            $table->string('status', 10)->default('pending'); // pending, confirmed, rejected
            $table->foreignId('payment_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('reject_reason', 200)->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->string('client_token', 40)->nullable();

            $table->timestamps();

            // Double-tap: same page se do baar bheja to ek hi claim.
            $table->unique(['invoice_id', 'client_token'], 'claims_invoice_token_unique');
            $table->index(['user_id', 'status']);
            $table->index(['invoice_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_claims');
    }
};
