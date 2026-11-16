<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->unique(['user_id', 'phone'], 'customers_user_phone_unique');
            $table->unique(['user_id', 'gstin'], 'customers_user_gstin_unique');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique('customers_user_phone_unique');
            $table->dropUnique('customers_user_gstin_unique');
        });
    }
};
