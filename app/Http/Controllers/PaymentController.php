<?php

namespace App\Http\Controllers;

use App\Exceptions\SharedReferenceException;
use App\Http\Requests\StorePaymentRequest;
use App\Services\PaymentRecorder;
use App\Services\PaymentVoider;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use InvalidArgumentException;

class PaymentController extends Controller
{
    public function store(StorePaymentRequest $request, int $invoice, PaymentRecorder $recorder)
    {
        try {
            $payment = $recorder->record($request->user(), $invoice, $request->validated());
        } catch (UniqueConstraintViolationException $e) {
            // Peeche ka backstop: same token ek saath do baar aaya.
            return redirect()->route('invoices.show', $invoice)
                ->with('success', 'This payment was already recorded.');
        } catch (SharedReferenceException $e) {
            // Error nahi, confirm poochna hai: form wapas, saath mein pehle wale payments.
            return back()->withInput()
                ->with('shared_reference', $e->matches)
                ->with('shared_reference_cheque', $e->isCheque);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['payment' => $e->getMessage()]);
        }

        $message = $payment->wasRecentlyCreated
            ? 'Payment of ' . Money::inr($payment->amount) . ' recorded.'
            : 'This payment was already recorded.';

        return redirect()->route('invoices.show', $invoice)->with('success', $message);
    }

    public function void(Request $request, int $payment, PaymentVoider $voider)
    {
        $data = $request->validateWithBag('void', [
            'void_reason' => ['required', 'string', 'min:3', 'max:200'],
        ], [
            'void_reason.required' => 'Enter a reason to void this payment.',
            'void_reason.min'      => 'Reason must be at least 3 characters.',
            'void_reason.max'      => 'Reason can be up to 200 characters.',
        ]);

        try {
            $voided = $voider->void($request->user(), $payment, $data['void_reason']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['void_reason' => $e->getMessage()], 'void');
        }

        $message = $voided->wasChanged('voided_at')
            ? 'Payment voided.'
            : 'This payment was already voided.';

        return redirect()->route('invoices.show', $voided->invoice_id)->with('success', $message);
    }
}