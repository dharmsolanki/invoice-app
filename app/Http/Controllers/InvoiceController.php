<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Services\InvoiceCreator;
use App\Services\InvoiceUpdater;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Services\InvoiceCanceller;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;
use App\Exceptions\SimilarInvoiceException;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $invoices = $request->user()->invoices()
            ->with('customer:id,name')
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(20);

        return view('invoices.index', compact('invoices'));
    }

    public function create(Request $request)
    {
        $user = $request->user();

        $customers = $user->customers()->orderBy('name')->get(['id', 'name']);
        $clientToken = Str::random(32);
        $hasGstin = filled($user->businessProfile?->gstin);
        $ready = $user->businessProfile && $user->hasAcceptedDeclaration();

        return response()
            ->view('invoices.create', compact('customers', 'clientToken', 'hasGstin', 'ready'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function store(StoreInvoiceRequest $request, InvoiceCreator $creator)
    {
        $data  = $request->safe()->except('items');
        $items = $request->validated()['items'];

        try {
            $invoice = $creator->create($request->user(), $data, $items);
        } catch (SimilarInvoiceException $e) {
            // Error nahi, confirm poochna hai: form wapas, saath mein purane invoice ki jaankari.
            return back()->withInput()->with('similar_invoice', [
                'number' => $e->invoiceNumber,
                'total'  => $e->total,
                'when'   => $e->when,
            ]);
        } catch (UniqueConstraintViolationException $e) {
            // Same client_token ek saath do baar aaya: double-click ya retry.
            $existing = $request->user()->invoices()
                ->where('client_token', $request->input('client_token'))
                ->first();

            if ($existing) {
                return redirect()->route('invoices.index')
                    ->with('success', "Invoice {$existing->invoice_number} was already created.");
            }

            return back()->withInput()
                ->withErrors(['items' => 'Could not save the invoice. Please try again.']);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['items' => $e->getMessage()]);
        }

        $message = $invoice->wasRecentlyCreated
            ? "Invoice {$invoice->invoice_number} created."
            : "Invoice {$invoice->invoice_number} was already created.";

        return redirect()->route('invoices.index')->with('success', $message);
    }

    public function show(Request $request, int $invoice)
    {
        $invoice = $request->user()->invoices()
            ->with(['customer', 'items'])
            ->findOrFail($invoice);

        $payments     = $invoice->payments()->orderBy('paid_on')->orderBy('id')->get();
        $paidPaise    = $invoice->paidAmountInPaise();
        $balancePaise = max($invoice->totalInPaise() - $paidPaise, 0);
        $paid         = \App\Support\Money::fromPaise($paidPaise);
        $balance      = \App\Support\Money::fromPaise($balancePaise);
        $paymentToken = Str::random(32);

        return response()
            ->view('invoices.show', compact('invoice', 'payments', 'paid', 'balance', 'balancePaise', 'paymentToken'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    
    public function cancel(Request $request, int $invoice, InvoiceCanceller $canceller)
    {
        $data = $request->validateWithBag('cancel', [
            'cancel_reason' => ['required', 'string', 'min:3', 'max:200'],
        ], [
            'cancel_reason.required' => 'Enter a reason to cancel this invoice.',
            'cancel_reason.min'      => 'Reason must be at least 3 characters.',
            'cancel_reason.max'      => 'Reason can be up to 200 characters.',
        ]);

        try {
            $cancelled = $canceller->cancel($request->user(), $invoice, $data['cancel_reason']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['cancel_reason' => $e->getMessage()], 'cancel');
        }

        return redirect()->route('invoices.show', $cancelled->id)
            ->with('success', "Invoice {$cancelled->invoice_number} cancelled.");
    }

    
    public function edit(Request $request, int $invoice)
    {
        $user    = $request->user();
        $invoice = $user->invoices()->with('items')->findOrFail($invoice);

        if ($invoice->isCancelled()) {
            return redirect()->route('invoices.show', $invoice->id)
                ->with('error', 'A cancelled invoice cannot be edited.');
        }

        $customers = $user->customers()->orderBy('name')->get(['id', 'name']);
        $hasGstin  = filled($user->businessProfile?->gstin);
        $limited   = $invoice->hasActivePayments();

        return response()
            ->view('invoices.edit', compact('invoice', 'customers', 'hasGstin', 'limited'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function update(UpdateInvoiceRequest $request, int $invoice, InvoiceUpdater $updater)
    {
        $data  = $request->safe()->except('items');
        $items = $request->validated()['items'] ?? [];

        try {
            $updated = $updater->update($request->user(), $invoice, $data, $items);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['items' => $e->getMessage()]);
        }

        return redirect()->route('invoices.show', $updated->id)
            ->with('success', "Invoice {$updated->invoice_number} updated.");
    }
}
