<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Manual number wale invoice ka sequence nahi hota (NULL).
            $table->unsignedInteger('sequence')->nullable()->change();
        });
    }

    public function down(): void
    {
        // NULL sequence wale rows ho to wapas NOT NULL nahi ho sakta.
        Schema::table('invoices', function (Blueprint $table) {
            $table->unsignedInteger('sequence')->nullable(false)->change();
        });
    }
};