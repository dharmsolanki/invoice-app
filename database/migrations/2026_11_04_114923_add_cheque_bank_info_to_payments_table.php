<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('cheque_ifsc', 11)->nullable()->after('reference_key');
            $table->string('cheque_bank_code', 4)->nullable()->after('cheque_ifsc');
            $table->string('cheque_bank_name', 100)->nullable()->after('cheque_bank_code');
            $table->string('cheque_branch', 100)->nullable()->after('cheque_bank_name');

            $table->index(['user_id', 'cheque_bank_code', 'reference_key'], 'payments_cheque_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_cheque_lookup_idx');
            $table->dropColumn(['cheque_ifsc', 'cheque_bank_code', 'cheque_bank_name', 'cheque_branch']);
        });
    }
};
