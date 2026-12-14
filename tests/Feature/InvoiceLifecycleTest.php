<?php

namespace Tests\Feature;

use App\Exceptions\SimilarInvoiceException;
use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoiceCanceller;
use App\Services\InvoiceCreator;
use App\Services\InvoiceUpdater;
use App\Services\PaymentRecorder;
use App\Services\PaymentVoider;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\Concerns\CreatesInvoiceData;
use Tests\TestCase;

class InvoiceLifecycleTest extends TestCase
{
    use RefreshDatabase;
    use CreatesInvoiceData;

    private const GSTIN = '24ABCDE1234F1Z5';

    private function item(array $over = []): array
    {
        return $over + ['description' => 'Item', 'quantity' => 1, 'rate' => 100, 'gst_rate' => 0];
    }

    /** Edit ka data: customer wahi, date wahi, baaki $over se. */
    private function editData(Invoice $invoice, array $over = []): array
    {
        return $over + [
            'customer_id'  => $invoice->customer_id,
            'invoice_date' => $invoice->invoice_date->toDateString(),
            'due_date'     => null,
            'notes'        => null,
        ];
    }

    private function update(User $user, Invoice $invoice, array $data, ?array $items = null): Invoice
    {
        return app(InvoiceUpdater::class)->update($user, $invoice->id, $data, $items ?? [$this->item()]);
    }

    private function cancel(User $user, Invoice $invoice, string $reason = 'wrong customer'): Invoice
    {
        return app(InvoiceCanceller::class)->cancel($user, $invoice->id, $reason);
    }

    private function pay(User $user, Invoice $invoice, string $amount): void
    {
        app(PaymentRecorder::class)->record($user, $invoice->id, [
            'method' => 'cash', 'amount' => $amount, 'paid_on' => '2026-12-03',
        ]);
    }

    // ---------- Create ----------

    public function test_invoice_is_created_with_items_and_totals(): void
    {
        $user = $this->makeSupplier(['gstin' => self::GSTIN]);

        $invoice = $this->makeInvoice($user, [], [
            $this->item(['description' => 'A', 'quantity' => 2, 'rate' => 100, 'gst_rate' => 18]),
            $this->item(['description' => 'B', 'quantity' => 1, 'rate' => 50]),
        ]);

        $this->assertSame('250.00', (string) $invoice->subtotal);
        $this->assertSame('36.00', (string) $invoice->tax_total);
        $this->assertSame('286.00', (string) $invoice->total);
        $this->assertSame('pending', $invoice->status);
        $this->assertCount(2, $invoice->items);
        $this->assertSame(40, strlen($invoice->public_token));
    }

    public function test_invoice_keeps_seller_and_customer_snapshot(): void
    {
        $user = $this->makeSupplier(['business_name' => 'Snap Traders']);
        $customer = $this->makeCustomer($user, 'Snap Customer');

        $invoice = $this->makeInvoice($user, ['customer_id' => $customer->id]);

        $this->assertSame('Snap Traders', $invoice->seller_snapshot['business_name']);
        $this->assertSame('Snap Customer', $invoice->customer_snapshot['name']);
    }

    public function test_editing_a_customer_does_not_change_old_invoices(): void
    {
        $user = $this->makeSupplier();
        $customer = $this->makeCustomer($user, 'Old Name');
        $invoice = $this->makeInvoice($user, ['customer_id' => $customer->id]);

        $customer->update(['name' => 'New Name']);

        $this->assertSame('Old Name', $invoice->fresh()->customerDetails()['name']);
    }

    public function test_due_date_before_invoice_date_is_rejected(): void
    {
        $user = $this->makeSupplier();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Due date');

        $this->makeInvoice($user, ['due_date' => '2026-12-01']);
    }

    public function test_gst_needs_a_gstin_in_the_profile(): void
    {
        $user = $this->makeSupplier();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('GSTIN');

        $this->makeInvoice($user, [], [$this->item(['gst_rate' => 18])]);
    }

    public function test_gst_invoice_works_when_profile_has_gstin(): void
    {
        $user = $this->makeSupplier(['gstin' => self::GSTIN]);

        $invoice = $this->makeInvoice($user, [], [$this->item(['gst_rate' => 18])]);

        $this->assertSame('118.00', (string) $invoice->total);
    }

    public function test_invoice_needs_a_business_profile(): void
    {
        $user = User::factory()->create();
        $user->acceptDeclaration('127.0.0.1');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('business profile');

        $this->makeInvoice($user);
    }

    public function test_invoice_needs_the_declaration_accepted(): void
    {
        $user = User::factory()->create();
        $user->businessProfile()->create(['business_name' => 'No Declaration Co']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('declaration');

        $this->makeInvoice($user);
    }

    public function test_cannot_use_another_suppliers_customer(): void
    {
        $owner = $this->makeSupplier();
        $other = $this->makeSupplier();
        $customer = $this->makeCustomer($owner);

        $this->expectException(ModelNotFoundException::class);

        $this->makeInvoice($other, ['customer_id' => $customer->id]);
    }

    public function test_same_client_token_returns_the_same_invoice(): void
    {
        $user = $this->makeSupplier();
        $customer = $this->makeCustomer($user);

        $first = $this->makeInvoice($user, ['customer_id' => $customer->id, 'client_token' => 'tok-1']);
        $again = $this->makeInvoice($user, ['customer_id' => $customer->id, 'client_token' => 'tok-1']);

        $this->assertSame($first->id, $again->id);
        $this->assertSame(1, Invoice::count());
    }

    public function test_similar_invoice_in_ten_minutes_needs_confirmation(): void
    {
        $user = $this->makeSupplier();
        $customer = $this->makeCustomer($user);

        $this->makeInvoice($user, ['customer_id' => $customer->id]);

        try {
            $this->makeInvoice($user, ['customer_id' => $customer->id, 'confirm_similar' => false]);
            $this->fail('A similar invoice should ask for confirmation.');
        } catch (SimilarInvoiceException $e) {
            $this->assertSame(1, Invoice::count());
        }

        $this->makeInvoice($user, ['customer_id' => $customer->id, 'confirm_similar' => true]);
        $this->assertSame(2, Invoice::count());
    }

    // ---------- Edit ----------

    public function test_edit_without_payments_recalculates_and_keeps_the_number(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $edited = $this->update($user, $invoice, $this->editData($invoice, ['notes' => 'new note']), [
            $this->item(['description' => 'Edited', 'quantity' => 2, 'rate' => 100]),
        ]);

        $this->assertSame($invoice->invoice_number, $edited->invoice_number);
        $this->assertSame($invoice->public_token, $edited->public_token);
        $this->assertSame('200.00', (string) $edited->total);
        $this->assertSame('new note', $edited->notes);
        $this->assertSame('pending', $edited->status);
        $this->assertCount(1, $edited->items);
        $this->assertSame('Edited', $edited->items->first()->description);
    }

    public function test_changing_the_customer_takes_a_new_snapshot(): void
    {
        $user = $this->makeSupplier();
        $old = $this->makeCustomer($user, 'Old Customer');
        $new = $this->makeCustomer($user, 'New Customer');
        $invoice = $this->makeInvoice($user, ['customer_id' => $old->id]);

        $edited = $this->update($user, $invoice, $this->editData($invoice, ['customer_id' => $new->id]));

        $this->assertSame('New Customer', $edited->customer_snapshot['name']);
    }

    public function test_same_customer_keeps_the_original_snapshot(): void
    {
        $user = $this->makeSupplier();
        $customer = $this->makeCustomer($user, 'Original Name');
        $invoice = $this->makeInvoice($user, ['customer_id' => $customer->id]);

        $customer->update(['name' => 'Renamed']);

        $edited = $this->update($user, $invoice, $this->editData($invoice));

        $this->assertSame('Original Name', $edited->customer_snapshot['name']);
    }

    public function test_invoice_with_payments_only_allows_due_date_and_notes(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);
        $this->pay($user, $invoice, '40.00');

        $edited = $this->update(
            $user,
            $invoice,
            $this->editData($invoice, ['due_date' => '2026-12-20', 'notes' => 'follow up']),
            [$this->item(['quantity' => 5, 'rate' => 999])], // ignore hona chahiye
        );

        $this->assertSame('100.00', (string) $edited->total);
        $this->assertSame('2026-12-20', $edited->due_date->toDateString());
        $this->assertSame('follow up', $edited->notes);
        $this->assertSame('partial', $edited->status);
    }

    public function test_edit_cannot_move_the_date_to_another_financial_year(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user); // 2026-27

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('financial year');

        $this->update($user, $invoice, $this->editData($invoice, ['invoice_date' => '2026-03-15']));
    }

    public function test_edit_due_date_before_invoice_date_is_rejected(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Due date');

        $this->update($user, $invoice, $this->editData($invoice, ['due_date' => '2026-12-01']));
    }

    public function test_edit_with_gst_needs_a_gstin(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('GSTIN');

        $this->update($user, $invoice, $this->editData($invoice), [$this->item(['gst_rate' => 18])]);
    }

    public function test_edit_needs_at_least_one_item(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('at least one item');

        $this->update($user, $invoice, $this->editData($invoice), []);
    }

    public function test_cancelled_invoice_cannot_be_edited(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);
        $this->cancel($user, $invoice);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('cancelled');

        $this->update($user, $invoice, $this->editData($invoice));
    }

    public function test_cannot_edit_another_suppliers_invoice(): void
    {
        $owner = $this->makeSupplier();
        $other = $this->makeSupplier();
        $invoice = $this->makeInvoice($owner);

        $this->expectException(ModelNotFoundException::class);

        $this->update($other, $invoice, $this->editData($invoice));
    }

    // ---------- Cancel ----------

    public function test_cancel_marks_the_invoice_and_keeps_the_number(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $cancelled = $this->cancel($user, $invoice, 'wrong customer');

        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame('wrong customer', $cancelled->cancel_reason);
        $this->assertNotNull($cancelled->cancelled_at);
        $this->assertSame($invoice->invoice_number, $cancelled->invoice_number);
        $this->assertSame('cancelled', $cancelled->display_status);
    }

    public function test_cancelled_number_is_not_reused(): void
    {
        $user = $this->makeSupplier();
        $first = $this->makeInvoice($user);
        $this->cancel($user, $first);

        $next = $this->makeInvoice($user);

        $this->assertSame('INV/2026-27/0001', $first->invoice_number);
        $this->assertSame('INV/2026-27/0002', $next->invoice_number);
    }

    public function test_cancel_needs_a_reason(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('reason');

        $this->cancel($user, $invoice, '   ');
    }

    public function test_invoice_with_a_payment_cannot_be_cancelled_until_it_is_voided(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);
        $this->pay($user, $invoice, '40.00');

        try {
            $this->cancel($user, $invoice);
            $this->fail('An invoice with a payment must not be cancelled.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('payments', $e->getMessage());
        }

        $payment = $invoice->payments()->first();
        app(PaymentVoider::class)->void($user, $payment->id, 'entered by mistake');

        $this->assertSame('cancelled', $this->cancel($user, $invoice)->status);
    }

    public function test_cancelling_twice_is_rejected(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);
        $this->cancel($user, $invoice);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('already cancelled');

        $this->cancel($user, $invoice);
    }

    public function test_cannot_cancel_another_suppliers_invoice(): void
    {
        $owner = $this->makeSupplier();
        $other = $this->makeSupplier();
        $invoice = $this->makeInvoice($owner);

        $this->expectException(ModelNotFoundException::class);

        $this->cancel($other, $invoice);
    }

    public function test_cancelled_status_survives_a_status_refresh(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);
        $this->cancel($user, $invoice);

        $fresh = $invoice->fresh();
        $fresh->refreshPaymentStatus();

        $this->assertSame('cancelled', $fresh->fresh()->status);
    }
}