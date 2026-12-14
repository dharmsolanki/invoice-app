<?php

namespace Tests\Feature;

use App\Exceptions\SharedReferenceException;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\InvoiceCanceller;
use App\Services\PaymentRecorder;
use App\Services\PaymentVoider;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\Concerns\CreatesInvoiceData;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;
    use CreatesInvoiceData;

    // Invoice banane ke baad total Rs 100.00 hota hai (helper ka default item).

    private function pay(User $user, Invoice $invoice, array $over = []): Payment
    {
        return app(PaymentRecorder::class)->record($user, $invoice->id, $over + [
            'method'  => 'cash',
            'amount'  => '100.00',
            'paid_on' => '2026-12-03',
        ]);
    }

    private function void(User $user, Payment $payment, string $reason = 'entered by mistake'): Payment
    {
        return app(PaymentVoider::class)->void($user, $payment->id, $reason);
    }

    public function test_full_payment_marks_invoice_paid(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $payment = $this->pay($user, $invoice);

        $this->assertSame('100.00', (string) $payment->amount);
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_partial_payments_move_status_to_partial_then_paid(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $this->pay($user, $invoice, ['amount' => '40.00']);
        $this->assertSame('partial', $invoice->fresh()->status);

        $this->pay($user, $invoice, ['amount' => '60.00']);
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_payment_more_than_balance_is_rejected(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $this->pay($user, $invoice, ['amount' => '40.00']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('more than the balance');

        $this->pay($user, $invoice, ['amount' => '60.01']);
    }

    public function test_payment_on_fully_paid_invoice_is_rejected(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $this->pay($user, $invoice);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('already fully paid');

        $this->pay($user, $invoice, ['amount' => '1.00']);
    }

    public function test_amount_must_be_a_positive_number(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        foreach (['abc', '-5', '1.234', '', '0', '0.00'] as $bad) {
            try {
                $this->pay($user, $invoice, ['amount' => $bad]);
                $this->fail("Amount '{$bad}' should be rejected.");
            } catch (InvalidArgumentException $e) {
                $this->assertTrue(true);
            }
        }

        $this->assertSame(0, Payment::count());
    }

    public function test_upi_payment_needs_a_reference(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('UTR');

        $this->pay($user, $invoice, ['method' => 'upi']);
    }

    public function test_reference_must_be_4_to_40_valid_characters(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        foreach (['AB', 'UT R1234', 'UTR#1234', str_repeat('A', 41)] as $bad) {
            try {
                $this->pay($user, $invoice, ['method' => 'upi', 'reference' => $bad, 'amount' => '10.00']);
                $this->fail("Reference '{$bad}' should be rejected.");
            } catch (InvalidArgumentException $e) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_reference_is_saved_in_capitals_with_a_clean_key(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $payment = $this->pay($user, $invoice, ['method' => 'upi', 'reference' => ' ab-12/34 ']);

        $this->assertSame('AB-12/34', $payment->reference);
        $this->assertSame('AB1234', $payment->reference_key);
    }

    public function test_same_reference_twice_on_one_invoice_is_blocked(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $this->pay($user, $invoice, ['method' => 'upi', 'reference' => 'UTR123456', 'amount' => '40.00']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('already recorded for this invoice');

        $this->pay($user, $invoice, ['method' => 'upi', 'reference' => 'utr-123456', 'amount' => '40.00']);
    }

    public function test_same_reference_for_a_different_customer_is_blocked(): void
    {
        $user = $this->makeSupplier();
        $one = $this->makeInvoice($user);
        $two = $this->makeInvoice($user); // alag customer

        $this->pay($user, $one, ['method' => 'upi', 'reference' => 'UTR123456']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('different customer');

        $this->pay($user, $two, ['method' => 'upi', 'reference' => 'UTR123456']);
    }

    public function test_same_reference_for_same_customer_needs_confirmation(): void
    {
        $user = $this->makeSupplier();
        $customer = $this->makeCustomer($user, 'Same Customer');
        $one = $this->makeInvoice($user, ['customer_id' => $customer->id]);
        $two = $this->makeInvoice($user, ['customer_id' => $customer->id]);

        $this->pay($user, $one, ['method' => 'upi', 'reference' => 'UTR123456', 'amount' => '50.00']);

        try {
            $this->pay($user, $two, ['method' => 'upi', 'reference' => 'UTR123456', 'amount' => '50.00']);
            $this->fail('Shared reference should ask for confirmation.');
        } catch (SharedReferenceException $e) {
            $this->assertSame(1, Payment::count());
        }

        $confirmed = $this->pay($user, $two, [
            'method'                   => 'upi',
            'reference'                => 'UTR123456',
            'amount'                   => '50.00',
            'confirm_shared_reference' => true,
        ]);

        $this->assertTrue((bool) $confirmed->shared_reference_confirmed);
        $this->assertSame(2, Payment::count());
    }

    public function test_payment_date_cannot_be_before_invoice_date(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user); // invoice date 2026-12-03

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('before the invoice date');

        $this->pay($user, $invoice, ['paid_on' => '2026-12-02']);
    }

    public function test_payment_date_cannot_be_in_the_future(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('future');

        $this->pay($user, $invoice, ['paid_on' => today()->addDay()->toDateString()]);
    }

    public function test_same_client_token_returns_the_same_payment(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $first = $this->pay($user, $invoice, ['amount' => '40.00', 'client_token' => 'tok-1']);
        $again = $this->pay($user, $invoice, ['amount' => '40.00', 'client_token' => 'tok-1']);

        $this->assertSame($first->id, $again->id);
        $this->assertSame(1, Payment::count());
    }

    public function test_cannot_pay_another_suppliers_invoice(): void
    {
        $owner = $this->makeSupplier();
        $other = $this->makeSupplier();
        $invoice = $this->makeInvoice($owner);

        $this->expectException(ModelNotFoundException::class);

        $this->pay($other, $invoice);
    }

    public function test_invalid_method_is_rejected(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('valid payment method');

        $this->pay($user, $invoice, ['method' => 'bitcoin']);
    }

    public function test_cheque_number_must_be_6_digits(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('6 digits');

        $this->pay($user, $invoice, ['method' => 'cheque', 'reference' => '12345', 'cheque_ifsc' => 'SBIN0001234']);
    }

    public function test_cheque_with_unknown_ifsc_is_rejected(): void
    {
        Http::fake(['*' => Http::response([], 404)]);

        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('could not find this IFSC');

        $this->pay($user, $invoice, ['method' => 'cheque', 'reference' => '123456', 'cheque_ifsc' => 'SBIN0001234']);
    }

    public function test_cannot_pay_a_cancelled_invoice(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        app(InvoiceCanceller::class)->cancel($user, $invoice->id, 'wrong customer');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('cancelled');

        $this->pay($user, $invoice);
    }

    public function test_void_needs_a_reason(): void
    {
        $user = $this->makeSupplier();
        $payment = $this->pay($user, $this->makeInvoice($user));

        $this->expectException(InvalidArgumentException::class);

        $this->void($user, $payment, 'ab');
    }

    public function test_void_brings_invoice_status_back(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $full = $this->pay($user, $invoice);
        $this->assertSame('paid', $invoice->fresh()->status);

        $this->void($user, $full);
        $invoice = $invoice->fresh();
        $this->assertSame('pending', $invoice->status);
        $this->assertNotNull($full->fresh()->voided_at);

        // Do payments me se ek void: partial.
        $a = $this->pay($user, $invoice, ['amount' => '40.00']);
        $b = $this->pay($user, $invoice, ['amount' => '60.00']);
        $this->assertSame('paid', $invoice->fresh()->status);

        $this->void($user, $b);
        $this->assertSame('partial', $invoice->fresh()->status);
    }

    public function test_voiding_twice_keeps_the_first_reason(): void
    {
        $user = $this->makeSupplier();
        $payment = $this->pay($user, $this->makeInvoice($user));

        $this->void($user, $payment, 'first reason');
        $this->void($user, $payment, 'second reason');

        $this->assertSame('first reason', $payment->fresh()->void_reason);
    }

    public function test_voided_reference_can_be_used_again(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        $first = $this->pay($user, $invoice, ['method' => 'upi', 'reference' => 'UTR123456', 'amount' => '40.00']);
        $this->void($user, $first);

        $again = $this->pay($user, $invoice, ['method' => 'upi', 'reference' => 'UTR123456', 'amount' => '40.00']);

        $this->assertNull($again->voided_at);
    }

    public function test_cannot_void_another_suppliers_payment(): void
    {
        $owner = $this->makeSupplier();
        $other = $this->makeSupplier();
        $payment = $this->pay($owner, $this->makeInvoice($owner));

        $this->expectException(ModelNotFoundException::class);

        $this->void($other, $payment);
    }
}