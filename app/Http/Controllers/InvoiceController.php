<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Services\InvoiceCreator;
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
}
