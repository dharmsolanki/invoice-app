<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = $request->user()->customers()->withCount('invoices')->latest()->paginate(20);

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(StoreCustomerRequest $request)
    {
        try {
            $request->user()->customers()->create($request->validated());
        } catch (UniqueConstraintViolationException $e) {
            return back()->withInput()->withErrors([
                'name' => 'This customer was already saved. Check the customer list.',
            ]);
        }

        return redirect()->route('customers.index')->with('success', 'Customer added.');
    }

    public function edit(Request $request, int $customer)
    {
        // Doosre supplier ka customer hua to 404.
        $customer = $request->user()->customers()->withCount('invoices')->findOrFail($customer);

        return view('customers.edit', compact('customer'));
    }

    public function update(StoreCustomerRequest $request, int $customer)
    {
        $customer = $request->user()->customers()->findOrFail($customer);

        try {
            $customer->update($request->validated());
        } catch (UniqueConstraintViolationException $e) {
            return back()->withInput()->withErrors([
                'phone' => 'Another customer already has this phone number or GSTIN.',
            ]);
        }

        return redirect()->route('customers.index')->with('success', 'Customer updated.');
    }

    public function destroy(Request $request, int $customer)
    {
        $customer = $request->user()->customers()->findOrFail($customer);

        if ($customer->invoices()->exists()) {
            return redirect()->route('customers.index')
                ->with('error', "{$customer->name} has invoices and cannot be deleted.");
        }

        try {
            $customer->delete();
        } catch (QueryException $e) {
            // Isi beech koi invoice ban gaya to DB delete rok deta hai.
            return redirect()->route('customers.index')
                ->with('error', "{$customer->name} has invoices and cannot be deleted.");
        }

        return redirect()->route('customers.index')->with('success', 'Customer deleted.');
    }
}