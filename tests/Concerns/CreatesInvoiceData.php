<?php

namespace Tests\Concerns;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoiceCreator;

trait CreatesInvoiceData
{
    /** Supplier: profile bana hua aur declaration accept kiya hua. */
    protected function makeSupplier(array $profile = []): User
    {
        $user = User::factory()->create();

        $user->businessProfile()->create($profile + [
            'business_name' => 'Test Traders',
            'address'       => 'Ahmedabad',
        ]);

        $user->acceptDeclaration('127.0.0.1');

        return $user;
    }

    protected function makeCustomer(User $user, string $name = 'Test Customer'): Customer
    {
        return $user->customers()->create(['name' => $name]);
    }

    /**
     * Ek invoice banata hai. $over se data badlo (customer_id, invoice_date,
     * number_mode, invoice_number...). $items na do to ek Rs 100 ka item.
     */
    protected function makeInvoice(User $user, array $over = [], ?array $items = null): Invoice
    {
        $data = $over + [
            'invoice_date'    => '2026-12-03',
            'confirm_similar' => true,
        ];

        if (! isset($data['customer_id'])) {
            $data['customer_id'] = $this->makeCustomer($user, 'C' . uniqid())->id;
        }

        $items ??= [['description' => 'Item', 'quantity' => 1, 'rate' => 100, 'gst_rate' => 0]];

        return app(InvoiceCreator::class)->create($user, $data, $items);
    }
}