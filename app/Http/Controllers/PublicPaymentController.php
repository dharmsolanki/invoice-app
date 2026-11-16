<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Support\Money;

class PublicPaymentController extends Controller
{
    public function show(string $token)
    {
        // Token galat ho ya na mile: ek hi 404, taaki pata na chale kaunsa token sahi hai.
        $invoice = Invoice::where('public_token', $token)
            ->with('user.businessProfile')
            ->firstOrFail();

        $balancePaise = max($invoice->totalInPaise() - $invoice->paidAmountInPaise(), 0);

        $total   = Money::fromPaise($invoice->totalInPaise());
        $paid    = Money::fromPaise($invoice->paidAmountInPaise());
        $balance = Money::fromPaise($balancePaise);

        $seller = $invoice->seller_snapshot ?? [];
        $upiId  = $invoice->user->businessProfile?->upi_id;

        $upiLink = null;

        if ($balancePaise > 0 && filled($upiId) && preg_match('/^[a-z0-9._-]{2,64}@[a-z][a-z0-9]{1,63}$/', $upiId)) {
            $name = mb_substr($seller['business_name'] ?? 'Seller', 0, 40);

            $upiLink = 'upi://pay?pa=' . $upiId
                . '&pn=' . rawurlencode($name)
                . '&am=' . $balance
                . '&cu=INR'
                . '&tn=' . rawurlencode('Invoice ' . $invoice->invoice_number);
        } else {
            $upiId = null;
        }

        return response()
            ->view('pay.show', compact('invoice', 'seller', 'total', 'paid', 'balance', 'balancePaise', 'upiId', 'upiLink'))
            ->withHeaders([
                'Cache-Control'   => 'no-store, no-cache, must-revalidate, max-age=0',
                'X-Robots-Tag'    => 'noindex, nofollow',
                'Referrer-Policy' => 'no-referrer',
            ]);
    }
}