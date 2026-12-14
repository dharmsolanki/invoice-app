<?php

namespace Tests\Feature;

use App\Services\InvoiceNumberService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\Concerns\CreatesInvoiceData;
use Tests\TestCase;

class InvoiceNumberingTest extends TestCase
{
    use RefreshDatabase;
    use CreatesInvoiceData;

    public function test_first_invoice_gets_number_0001(): void
    {
        $user = $this->makeSupplier();

        $invoice = $this->makeInvoice($user);

        $this->assertSame('INV/2026-27/0001', $invoice->invoice_number);
        $this->assertSame('2026-27', $invoice->financial_year);
        $this->assertEquals(1, $invoice->sequence);
    }

    public function test_numbers_increase_one_by_one(): void
    {
        $user = $this->makeSupplier();

        $this->makeInvoice($user);
        $second = $this->makeInvoice($user);
        $third = $this->makeInvoice($user);

        $this->assertSame('INV/2026-27/0002', $second->invoice_number);
        $this->assertSame('INV/2026-27/0003', $third->invoice_number);
    }

    public function test_financial_year_changes_on_1_april(): void
    {
        $fy = fn (string $date) => InvoiceNumberService::financialYear(Carbon::parse($date));

        $this->assertSame('2025-26', $fy('2026-03-31'));
        $this->assertSame('2026-27', $fy('2026-04-01'));
        $this->assertSame('2026-27', $fy('2027-03-31'));
        $this->assertSame('2027-28', $fy('2027-04-01'));
    }

    public function test_series_restarts_in_a_new_financial_year(): void
    {
        $user = $this->makeSupplier();

        $this->makeInvoice($user, ['invoice_date' => '2027-03-31']);
        $next = $this->makeInvoice($user, ['invoice_date' => '2027-04-05']);

        $this->assertSame('INV/2027-28/0001', $next->invoice_number);
    }

    public function test_each_supplier_has_their_own_series(): void
    {
        $a = $this->makeSupplier();
        $b = $this->makeSupplier();

        $this->makeInvoice($a);
        $this->makeInvoice($a);
        $first_of_b = $this->makeInvoice($b);

        $this->assertSame('INV/2026-27/0001', $first_of_b->invoice_number);
    }

    public function test_manual_number_is_saved_in_capitals_without_sequence(): void
    {
        $user = $this->makeSupplier();

        $invoice = $this->makeInvoice($user, [
            'number_mode'    => 'manual',
            'invoice_number' => ' abc/001 ',
        ]);

        $this->assertSame('ABC/001', $invoice->invoice_number);
        $this->assertNull($invoice->sequence);
        $this->assertSame('2026-27', $invoice->financial_year);
    }

    public function test_manual_number_does_not_change_the_auto_series(): void
    {
        $user = $this->makeSupplier();

        $this->makeInvoice($user, ['number_mode' => 'manual', 'invoice_number' => 'ABC-1']);
        $auto = $this->makeInvoice($user);

        $this->assertSame('INV/2026-27/0001', $auto->invoice_number);
        $this->assertEquals(1, $auto->sequence);
    }

    public function test_auto_number_skips_a_number_already_taken_manually(): void
    {
        $user = $this->makeSupplier();

        $this->makeInvoice($user, ['number_mode' => 'manual', 'invoice_number' => 'INV/2026-27/0001']);
        $auto = $this->makeInvoice($user);

        $this->assertSame('INV/2026-27/0002', $auto->invoice_number);
        $this->assertEquals(2, $auto->sequence);
    }

    public function test_two_manual_invoices_can_exist_together(): void
    {
        $user = $this->makeSupplier();

        $one = $this->makeInvoice($user, ['number_mode' => 'manual', 'invoice_number' => 'M-1']);
        $two = $this->makeInvoice($user, ['number_mode' => 'manual', 'invoice_number' => 'M-2']);

        $this->assertNull($one->sequence);
        $this->assertNull($two->sequence);
    }

    public function test_duplicate_manual_number_is_rejected_even_in_other_case(): void
    {
        $user = $this->makeSupplier();

        $this->makeInvoice($user, ['number_mode' => 'manual', 'invoice_number' => 'ABC-1']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('already used');

        $this->makeInvoice($user, ['number_mode' => 'manual', 'invoice_number' => 'abc-1']);
    }

    public function test_same_manual_number_is_allowed_for_a_different_supplier(): void
    {
        $a = $this->makeSupplier();
        $b = $this->makeSupplier();

        $this->makeInvoice($a, ['number_mode' => 'manual', 'invoice_number' => 'ABC-1']);
        $other = $this->makeInvoice($b, ['number_mode' => 'manual', 'invoice_number' => 'ABC-1']);

        $this->assertSame('ABC-1', $other->invoice_number);
    }

    public function test_manual_mode_without_a_number_is_rejected(): void
    {
        $user = $this->makeSupplier();

        $this->expectException(InvalidArgumentException::class);

        $this->makeInvoice($user, ['number_mode' => 'manual', 'invoice_number' => '']);
    }
}