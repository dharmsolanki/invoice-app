<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('reference_key', 40)->nullable()->after('reference');
            $table->boolean('shared_reference_confirmed')->default(false)->after('reference_key');
            $table->index(['user_id', 'reference_key']);
        });

        // Purane payments ka saaf reference bhi bhar do.
        DB::table('payments')->whereNotNull('reference')->orderBy('id')->each(function ($row) {
            DB::table('payments')->where('id', $row->id)->update([
                'reference_key' => preg_replace('/[^A-Z0-9]/', '', strtoupper($row->reference)) ?: null,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'reference_key']);
            $table->dropColumn(['reference_key', 'shared_reference_confirmed']);
        });
    }
};
