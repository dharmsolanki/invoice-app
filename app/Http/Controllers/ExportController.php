<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Support\Money;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    private const METHODS = [
        'upi'           => 'UPI',
        'bank_transfer' => 'Bank transfer',
        'cash'          => 'Cash',
        'cheque'        => 'Cheque',
        'other'         => 'Other',
    ];

    public function invoices(Request $request): StreamedResponse
    {
        $invoices = $request->user()->invoices()
            ->withSum(['payments as paid_sum' => fn ($q) => $q->whereNull('voided_at')], 'amount')
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();

        $rows = $invoices->map(function (Invoice $invoice) {
            $customer = $invoice->customerDetails();
            $total    = $this->paise($invoice->total);
            $paid     = $this->paise($invoice->paid_sum);
            $balance  = $invoice->isCancelled() ? 0 : max($total - $paid, 0);

            return [
                $invoice->invoice_number,
                $invoice->invoice_date->format('d/m/Y'),
                $invoice->due_date?->format('d/m/Y') ?? '',
                $this->text($customer['name'] ?? ''),
                $this->text($customer['gstin'] ?? ''),
                (string) $invoice->subtotal,
                (string) $invoice->tax_total,
                (string) $invoice->total,
                Money::fromPaise($paid),
                Money::fromPaise($balance),
                ucfirst($invoice->status),
                $this->text($invoice->notes),
                $this->text($invoice->cancel_reason),
            ];
        });

        return $this->csv('invoices', [
            'Invoice number', 'Invoice date', 'Due date', 'Customer', 'Customer GSTIN',
            'Subtotal', 'GST', 'Total', 'Paid', 'Balance', 'Status', 'Notes', 'Cancel reason',
        ], $rows);
    }

    public function payments(Request $request): StreamedResponse
    {
        $payments = $request->user()->payments()
            ->with('invoice')
            ->orderBy('paid_on')
            ->orderBy('id')
            ->get();

        $rows = $payments->map(function (Payment $payment) {
            $customer = $payment->invoice?->customerDetails() ?? [];

            return [
                $payment->paid_on->format('d/m/Y'),
                $payment->invoice?->invoice_number ?? '',
                $this->text($customer['name'] ?? ''),
                self::METHODS[$payment->method] ?? ucfirst((string) $payment->method),
                $this->text($payment->reference),
                (string) $payment->amount,
                $payment->voided_at ? 'Voided' : 'Active',
                $this->text($payment->void_reason),
                $this->text($payment->notes),
            ];
        });

        return $this->csv('payments', [
            'Payment date', 'Invoice number', 'Customer', 'Method', 'Reference',
            'Amount', 'Status', 'Void reason', 'Notes',
        ], $rows);
    }

    public function customers(Request $request): StreamedResponse
    {
        $rows = $request->user()->customers()
            ->orderBy('name')
            ->get()
            ->map(fn ($customer) => [
                $this->text($customer->name),
                $this->text($customer->phone),
                $this->text($customer->email),
                $this->text($customer->gstin),
                $this->text($customer->address),
            ]);

        return $this->csv('customers', ['Name', 'Phone', 'Email', 'GSTIN', 'Address'], $rows);
    }

    /**
     * Excel me sahi khulne wali CSV: BOM (Hindi/Gujarati/₹ ke liye), aur download.
     */
    private function csv(string $name, array $header, iterable $rows): StreamedResponse
    {
        $filename = $name . '-' . today()->toDateString() . '.csv';

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ',', '"', '');

            foreach ($rows as $row) {
                fputcsv($out, $row, ',', '"', '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Text cell. "=", "+", "-", "@" se shuru ho to Excel use formula samajh ke chala
     * sakta hai (CSV injection), isliye aage ' laga dete hain.
     */
    private function text(?string $value): string
    {
        $value = (string) $value;

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    private function paise(mixed $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }
}