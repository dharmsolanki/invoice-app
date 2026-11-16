<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('client_token', 40)->nullable()->after('public_token');
            $table->unique(['user_id', 'client_token'], 'invoices_user_client_token_unique');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique('invoices_user_client_token_unique');
            $table->dropColumn('client_token');
        });
    }
};
