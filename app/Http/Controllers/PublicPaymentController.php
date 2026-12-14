<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Support\Money;
use App\Support\Upi;

class PublicPaymentController extends Controller
{
    public function show(string $token)
    {
        // Token galat ho ya na mile: ek hi 404, taaki pata na chale kaunsa token sahi hai.
        $invoice = Invoice::where('public_token', $token)
            ->with('user.businessProfile')
            ->firstOrFail();

        // Cancelled invoice pe koi amount due nahi, UPI link bhi nahi banega.
        $balancePaise = $invoice->isCancelled()
            ? 0
            : max($invoice->totalInPaise() - $invoice->paidAmountInPaise(), 0);

        $total   = Money::fromPaise($invoice->totalInPaise());
        $paid    = Money::fromPaise($invoice->paidAmountInPaise());
        $balance = Money::fromPaise($balancePaise);

        // Balance UPI limit se upar ho to UPI link/ID dikhana bekar hai (payment fail hoga).
        $overLimit = $balancePaise > 0 && Upi::exceedsLimit($balance);

        // Bank details (supplier ke abhi ke profile se, UPI ID ki tarah live).
        $bankProfile = $invoice->user->businessProfile;
        $bank = $bankProfile?->hasBankDetails()
            ? [
                'name'    => $bankProfile->account_holder ?: $bankProfile->business_name,
                'bank'    => $bankProfile->bank_name,
                'account' => $bankProfile->account_number,
                'ifsc'    => $bankProfile->ifsc,
            ]
            : null;

        $seller = $invoice->seller_snapshot ?? [];
        $upiId  = $invoice->user->businessProfile?->upi_id;

        $upiLink = null;

        if ($balancePaise > 0 && ! $overLimit && filled($upiId) && preg_match('/^[a-z0-9._-]{2,64}@[a-z][a-z0-9]{1,63}$/', $upiId)) {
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
            ->view('pay.show', compact('invoice', 'seller', 'total', 'paid', 'balance', 'balancePaise', 'upiId', 'upiLink', 'overLimit', 'bank'))
            ->withHeaders([
                'Cache-Control'   => 'no-store, no-cache, must-revalidate, max-age=0',
                'X-Robots-Tag'    => 'noindex, nofollow',
                'Referrer-Policy' => 'no-referrer',
            ]);
    }
}