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
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();

            $table->unsignedSmallInteger('position')->default(1);   // line order
            $table->string('description', 255);
            $table->string('hsn_code', 8)->nullable();

            $table->decimal('quantity', 10, 2);
            $table->decimal('rate', 12, 2);
            $table->decimal('gst_rate', 5, 2)->default(0);          // 0, 5, 12, 18, 28

            $table->decimal('line_subtotal', 12, 2);                // quantity x rate
            $table->decimal('line_tax', 12, 2);
            $table->decimal('line_total', 12, 2);

            $table->timestamps();

            $table->index('invoice_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
