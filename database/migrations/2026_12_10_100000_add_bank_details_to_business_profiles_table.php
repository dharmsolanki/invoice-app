<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->string('bank_name', 100)->nullable()->after('upi_id');
            $table->string('account_holder', 100)->nullable()->after('bank_name');
            $table->string('account_number', 18)->nullable()->after('account_holder');
            $table->string('ifsc', 11)->nullable()->after('account_number');
        });
    }

    public function down(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->dropColumn(['bank_name', 'account_holder', 'account_number', 'ifsc']);
        });
    }
};