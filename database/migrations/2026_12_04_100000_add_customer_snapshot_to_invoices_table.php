<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->json('customer_snapshot')->nullable()->after('seller_snapshot');
        });

        // Purane invoices: abhi ke customer data se freeze kar do.
        DB::table('invoices')
            ->whereNull('customer_snapshot')
            ->orderBy('id')
            ->chunkById(200, function ($invoices) {
                foreach ($invoices as $invoice) {
                    $customer = DB::table('customers')->where('id', $invoice->customer_id)->first();

                    if (! $customer) {
                        continue;
                    }

                    DB::table('invoices')->where('id', $invoice->id)->update([
                        'customer_snapshot' => json_encode([
                            'name'    => $customer->name,
                            'phone'   => $customer->phone,
                            'email'   => $customer->email,
                            'gstin'   => $customer->gstin,
                            'address' => $customer->address,
                        ]),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('customer_snapshot');
        });
    }
};