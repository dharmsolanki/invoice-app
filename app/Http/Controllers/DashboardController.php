<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $userId = $request->user()->id;

        // Cancelled invoices kisi hisaab me nahi.
        $billedQuery = Invoice::where('user_id', $userId)->where('status', '!=', 'cancelled');

        $billedPaise   = $this->paise((clone $billedQuery)->sum('total'));
        $invoiceCount  = (clone $billedQuery)->count();

        $receivedPaise = $this->paise(
            Payment::whereNull('voided_at')
                ->whereIn('invoice_id', (clone $billedQuery)->select('id'))
                ->sum('amount')
        );

        // Jin invoices me paisa baaki hai: pending + partial.
        $unpaid = Invoice::where('user_id', $userId)
            ->whereIn('status', ['pending', 'partial'])
            ->withSum(['payments as paid_sum' => fn ($q) => $q->whereNull('voided_at')], 'amount')
            ->get(['id', 'total', 'due_date']);

        $outstandingPaise = 0;
        $overduePaise     = 0;
        $overdueCount     = 0;

        foreach ($unpaid as $invoice) {
            $balance = max($this->paise($invoice->total) - $this->paise($invoice->paid_sum), 0);

            $outstandingPaise += $balance;

            if ($invoice->due_date && $invoice->due_date->lt(today())) {
                $overduePaise += $balance;
                $overdueCount++;
            }
        }

        $stats = [
            'invoice_count'     => $invoiceCount,
            'billed_paise'      => $billedPaise,
            'received_paise'    => $receivedPaise,
            'outstanding_paise' => $outstandingPaise,
            'unpaid_count'      => $unpaid->count(),
            'overdue_paise'     => $overduePaise,
            'overdue_count'     => $overdueCount,
        ];

        return view('dashboard', compact('stats'));
    }

    private function paise(mixed $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }
}