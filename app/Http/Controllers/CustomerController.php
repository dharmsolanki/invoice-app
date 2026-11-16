<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\StoreCustomerRequest;
use Illuminate\Database\UniqueConstraintViolationException;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = $request->user()->customers()->latest()->paginate(20);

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
}
