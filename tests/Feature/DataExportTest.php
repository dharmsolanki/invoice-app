<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\InvoiceCanceller;
use App\Services\PaymentRecorder;
use App\Services\PaymentVoider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesInvoiceData;
use Tests\TestCase;

class DataExportTest extends TestCase
{
    use RefreshDatabase;
    use CreatesInvoiceData;

    private const INVOICE_HEADER = [
        'Invoice number', 'Invoice date', 'Due date', 'Customer', 'Customer GSTIN',
        'Subtotal', 'GST', 'Total', 'Paid', 'Balance', 'Status', 'Notes', 'Cancel reason',
    ];

    private const PAYMENT_HEADER = [
        'Payment date', 'Invoice number', 'Customer', 'Method', 'Reference',
        'Amount', 'Status', 'Void reason', 'Notes',
    ];

    private const CUSTOMER_HEADER = ['Name', 'Phone', 'Email', 'GSTIN', 'Address'];

    public static function exportUrls(): array
    {
        return [
            'invoices'  => ['/export/invoices'],
            'payments'  => ['/export/payments'],
            'customers' => ['/export/customers'],
        ];
    }

    /** CSV ko rows ke array me padhta hai (BOM check ke saath). */
    private function rows($response): array
    {
        $response->assertOk();

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $lines = preg_split('/\r\n|\n/', trim(substr($content, 3)));

        return array_map(fn ($line) => str_getcsv($line, ',', '"', ''), $lines);
    }

    private function pay($user, $invoice, string $amount = '40.00')
    {
        return app(PaymentRecorder::class)->record($user, $invoice->id, [
            'method' => 'cash', 'amount' => $amount, 'paid_on' => '2026-12-03',
        ]);
    }

    #[DataProvider('exportUrls')]
    public function test_guest_is_sent_to_login(string $url): void
    {
        $this->get($url)->assertRedirect(route('login', absolute: false));
    }

    #[DataProvider('exportUrls')]
    public function test_unverified_user_is_sent_to_the_verify_page(string $url): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get($url)->assertRedirect(route('verification.notice', absolute: false));
    }

    public function test_invoices_csv_has_header_and_one_row_per_invoice(): void
    {
        $user = $this->makeSupplier();
        $customer = $this->makeCustomer($user, 'Acme');
        $invoice = $this->makeInvoice($user, ['customer_id' => $customer->id]);
        $this->pay($user, $invoice);

        $rows = $this->rows($this->actingAs($user)->get('/export/invoices'));

        $this->assertSame(self::INVOICE_HEADER, $rows[0]);
        $this->assertCount(2, $rows);
        $this->assertSame(
            [$invoice->invoice_number, '03/12/2026', '', 'Acme', '', '100.00', '0.00', '100.00', '40.00', '60.00', 'Partial', '', ''],
            $rows[1]
        );
    }

    public function test_cancelled_invoice_shows_status_reason_and_zero_balance(): void
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);
        app(InvoiceCanceller::class)->cancel($user, $invoice->id, 'wrong customer');

        $row = $this->rows($this->actingAs($user)->get('/export/invoices'))[1];

        $this->assertSame('Cancelled', $row[10]);
        $this->assertSame('0.00', $row[9]);
        $this->assertSame('wrong customer', $row[12]);
    }

    public function test_payments_csv_includes_voided_payments_clearly_marked(): void
    {
        $user = $this->makeSupplier();
        $customer = $this->makeCustomer($user, 'Acme');
        $invoice = $this->makeInvoice($user, ['customer_id' => $customer->id]);

        $this->pay($user, $invoice, '40.00');
        $second = $this->pay($user, $invoice, '10.00');
        app(PaymentVoider::class)->void($user, $second->id, 'entered by mistake');

        $rows = $this->rows($this->actingAs($user)->get('/export/payments'));

        $this->assertSame(self::PAYMENT_HEADER, $rows[0]);
        $this->assertCount(3, $rows);

        $byStatus = collect($rows)->skip(1)->keyBy(fn ($r) => $r[6]);

        $this->assertSame(
            ['03/12/2026', $invoice->invoice_number, 'Acme', 'Cash', '', '40.00', 'Active', '', ''],
            $byStatus['Active']
        );
        $this->assertSame('10.00', $byStatus['Voided'][5]);
        $this->assertSame('entered by mistake', $byStatus['Voided'][7]);
    }

    public function test_customers_csv(): void
    {
        $user = $this->makeSupplier();
        $this->makeCustomer($user, 'Acme');

        $rows = $this->rows($this->actingAs($user)->get('/export/customers'));

        $this->assertSame(self::CUSTOMER_HEADER, $rows[0]);
        $this->assertSame(['Acme', '', '', '', ''], $rows[1]);
    }

    #[DataProvider('exportUrls')]
    public function test_export_is_sent_as_a_csv_download(string $url): void
    {
        $user = $this->makeSupplier();

        $response = $this->actingAs($user)->get($url);

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString(trim($url, '/export/') ?: 'export', $response->headers->get('Content-Disposition'));
    }

    public function test_spreadsheet_formulas_are_neutralised(): void
    {
        $user = $this->makeSupplier();
        $this->makeCustomer($user, '=HYPERLINK("http://example.com")');
        $this->makeCustomer($user, '+91 98765 43210');
        $this->makeCustomer($user, '@SUM(1)');

        $rows = collect($this->rows($this->actingAs($user)->get('/export/customers')))->skip(1)->pluck(0)->all();

        sort($rows);

        $this->assertContains("'=HYPERLINK(\"http://example.com\")", $rows);
        $this->assertContains("'+91 98765 43210", $rows);
        $this->assertContains("'@SUM(1)", $rows);
    }

    public function test_other_suppliers_data_is_not_exported(): void
    {
        $mine = $this->makeSupplier();
        $other = $this->makeSupplier();

        $this->makeInvoice($mine);
        $theirInvoice = $this->makeInvoice($other);
        $this->pay($other, $theirInvoice);
        $this->makeCustomer($other, 'Their Customer');

        $invoices = $this->rows($this->actingAs($mine)->get('/export/invoices'));
        $payments = $this->rows($this->actingAs($mine)->get('/export/payments'));
        $customers = $this->rows($this->actingAs($mine)->get('/export/customers'));

        $this->assertCount(2, $invoices);
        $this->assertCount(1, $payments);
        $this->assertNotContains('Their Customer', array_column($customers, 0));
    }
}